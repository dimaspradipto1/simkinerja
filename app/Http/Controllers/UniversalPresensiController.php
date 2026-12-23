<?php

namespace App\Http\Controllers;

use App\Models\Kepanitiaan;
use App\Models\KepanitiaanPresensi;
use App\Models\KepanitiaanSesiAbsensi;
use App\Models\SkKepanitiaan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RealRashid\SweetAlert\Facades\Alert;
use Yajra\DataTables\Facades\DataTables;

class UniversalPresensiController extends Controller
{
    /**
     * Get list of attendance sessions for a specific kepanitiaan.
     */
    public function getSesiByKepanitiaan($kepanitiaanId)
    {
        $kepanitiaan = Kepanitiaan::with('sesiAbsensis.presensis')->findOrFail($kepanitiaanId);
        $sesis = $kepanitiaan->sesiAbsensis->map(function ($s) {
            $eligibleUserIds = $this->eligibleUserIds($s);
            $totalPresensi = $eligibleUserIds === null
                ? $s->presensis->count()
                : $s->presensis->whereIn('user_id', $eligibleUserIds)->count();

            return [
                'id' => $s->id,
                'nama_sesi' => $s->nama_sesi,
                'jenis_absen' => $s->jenis_absen ?: 'datang_pulang',
                'jenis_absen_label' => match ($s->jenis_absen) {
                    'datang_pulang' => 'Datang & Pulang (1 QR)',
                    'pulang' => 'Absen Pulang',
                    'rapat' => 'Absen Rapat (1 kali)',
                    default => 'Absen Datang',
                },
                'tanggal' => $s->tanggal ? date('d/m/Y', strtotime($s->tanggal)) : '-',
                'token' => $s->token,
                'is_active' => (bool) $s->is_active,
                'total_presensi' => $totalPresensi,
                'scan_url' => route('presensi.scan-proses', ['token' => $s->token]),
                'detail_url' => route('presensi.sesi.show', ['id' => $s->id]),
                'export_url' => route('presensi.sesi.export', ['id' => $s->id]),
            ];
        });

        return response()->json([
            'success' => true,
            'kepanitiaan' => $kepanitiaan->uraian_tugas,
            'sesis' => $sesis,
        ]);
    }

    /**
     * Process scanned QR Code to record attendance automatically via session token.
     */
    public function scanProses(Request $request, $token)
    {
        KepanitiaanSesiAbsensi::deleteWithoutKepanitiaan();
        $isAjax = $request->ajax() || $request->wantsJson();

        $sesi = KepanitiaanSesiAbsensi::where('token', $token)->first();
        if (!$sesi) {
            $msg = 'Sesi absensi tidak ditemukan atau token tidak valid.';
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }
            Alert::error('Gagal', $msg);
            return redirect()->route('kepanitiaan.index');
        }

        if (!$sesi->is_active) {
            $msg = 'Sesi absensi "' . $sesi->nama_sesi . '" sedang dinonaktifkan / ditutup oleh panitia.';
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => $msg], 400);
            }
            Alert::warning('Pemberitahuan', $msg);
            return redirect()->route('presensi.sesi.show', $sesi->id);
        }

        $authUser = Auth::user();
        if (!$authUser) {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
            }
            abort(401, 'Silakan login terlebih dahulu.');
        }

        $sessionType = in_array($sesi->jenis_absen, ['datang_pulang', 'datang', 'pulang', 'rapat'], true)
            ? $sesi->jenis_absen
            : 'datang_pulang';

        if ($sessionType === 'rapat' && !$this->isEligibleForSession($sesi, (int) $authUser->id)) {
            $msg = 'Anda tidak terdaftar sebagai anggota pada SK Kepanitiaan yang terkait dengan rapat ini.';
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            Alert::error('Akses Ditolak', $msg);
            return redirect()->route('kepanitiaan.index');
        }

        $now = now();
        $currentTime = $now->format('H:i');
        $todayStr = $now->toDateString();

        $presensi = KepanitiaanPresensi::firstOrNew([
            'kepanitiaan_sesi_absensi_id' => $sesi->id,
            'user_id' => $authUser->id,
        ]);

        $targetRedirect = ($authUser->isAdmin() || $authUser->isSuperAdmin())
            ? route('presensi.sesi.show', $sesi->id)
            : route('kepanitiaan.index');

        $alreadyDatang = !empty($presensi->hadir_datang) && (string) $presensi->hadir_datang === 'Hadir';
        $alreadyPulang = !empty($presensi->hadir_pulang) && (string) $presensi->hadir_pulang === 'Hadir';

        $parseWindowTime = function (?string $timeVal) use ($todayStr): ?\Carbon\Carbon {
            if (empty($timeVal)) {
                return null;
            }
            try {
                return \Carbon\Carbon::parse($todayStr . ' ' . substr(trim($timeVal), 0, 5));
            } catch (\Throwable $e) {
                return null;
            }
        };

        $modeRecorded = 'datang';

        if ($sessionType === 'datang_pulang') {
            $requestedSession = $request->query('session'); // 'datang', 'pulang', atau null (auto-detect)

            if ($alreadyDatang && $alreadyPulang) {
                $msg = 'Kehadiran Anda untuk "' . $sesi->nama_sesi . '" sudah lengkap (Datang: ' . ($presensi->waktu_datang ?? '-') . ' WIB, Pulang: ' . ($presensi->waktu_pulang ?? '-') . ' WIB).';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $msg]);
                }
                Alert::info('Sudah Lengkap', $msg);
                return redirect($targetRedirect);
            }

            // Jika barcode khusus Waktu Pulang di-scan, atau user sudah absen datang pada QR otomatis
            $shouldRecordPulang = ($requestedSession === 'pulang') || (empty($requestedSession) && $alreadyDatang);

            if ($requestedSession === 'datang' && $alreadyDatang) {
                $msg = 'Anda sudah absen datang pada pukul ' . ($presensi->waktu_datang ?? '-') . ' WIB. Silakan scan barcode Waktu Pulang saat jam pulang.';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $msg]);
                }
                Alert::info('Sudah Absen Datang', $msg);
                return redirect($targetRedirect);
            }

            if (!$shouldRecordPulang) {
                $mulaiDatang = $parseWindowTime($sesi->waktu_mulai_datang);
                $selesaiDatang = $parseWindowTime($sesi->waktu_selesai_datang);

                if ($mulaiDatang && $now->lt($mulaiDatang)) {
                    $msg = 'Absensi Datang untuk "' . $sesi->nama_sesi . '" baru dibuka pukul ' . $mulaiDatang->format('H:i') . ' WIB.';
                    if ($isAjax) {
                        return response()->json(['success' => false, 'message' => $msg], 400);
                    }
                    Alert::warning('Belum Dibuka', $msg);
                    return redirect($targetRedirect);
                }

                $presensi->hadir_datang = 'Hadir';
                $presensi->waktu_datang = $currentTime;
                $modeRecorded = 'datang';

                if ($selesaiDatang && $now->gt($selesaiDatang)) {
                    $lateMinutes = (int) $selesaiDatang->diffInMinutes($now);
                    $presensi->catatan_hadir_datang = 'Terlambat ' . $lateMinutes . ' menit (batas ' . $selesaiDatang->format('H:i') . ' WIB)';
                    $msg = 'Absensi Datang untuk "' . $sesi->nama_sesi . '" tercatat pada pukul ' . $currentTime . ' WIB (Terlambat ' . $lateMinutes . ' menit).';
                } else {
                    $msg = 'Absensi Datang untuk "' . $sesi->nama_sesi . '" berhasil dicatat pada pukul ' . $currentTime . ' WIB.';
                }
            } else {
                // Proses absen pulang
                if ($alreadyPulang) {
                    $msg = 'Anda sudah melakukan absensi pulang sebelumnya pada pukul ' . ($presensi->waktu_pulang ?? '-') . ' WIB.';
                    if ($isAjax) {
                        return response()->json(['success' => false, 'message' => $msg]);
                    }
                    Alert::info('Sudah Absen Pulang', $msg);
                    return redirect($targetRedirect);
                }

                $mulaiPulang = $parseWindowTime($sesi->waktu_mulai_pulang);
                if ($mulaiPulang && $now->lt($mulaiPulang)) {
                    $msg = 'Absensi Pulang baru dibuka pukul ' . $mulaiPulang->format('H:i') . ' WIB.';
                    if ($isAjax) {
                        return response()->json(['success' => false, 'message' => $msg], 400);
                    }
                    Alert::info('Belum Waktunya Pulang', $msg);
                    return redirect($targetRedirect);
                }

                $presensi->hadir_pulang = 'Hadir';
                $presensi->waktu_pulang = $currentTime;
                $modeRecorded = 'pulang';
                $msg = 'Absensi Pulang untuk "' . $sesi->nama_sesi . '" berhasil dicatat pada pukul ' . $currentTime . ' WIB. Kehadiran Anda telah lengkap!';
            }
        } elseif ($sessionType === 'datang' || $sessionType === 'rapat') {
            if ($alreadyDatang) {
                $label = $sessionType === 'rapat' ? 'rapat' : 'datang';
                $msg = 'Anda sudah melakukan absensi ' . $label . ' sebelumnya pada jam ' . ($presensi->waktu_datang ?? '-') . ' WIB.';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $msg]);
                }
                Alert::warning('Info', $msg);
                return redirect($targetRedirect);
            }

            $mulaiDatang = $parseWindowTime($sesi->waktu_mulai_datang);
            $selesaiDatang = $parseWindowTime($sesi->waktu_selesai_datang);
            if ($mulaiDatang && $now->lt($mulaiDatang)) {
                $msg = 'Absensi untuk "' . $sesi->nama_sesi . '" baru dibuka pukul ' . $mulaiDatang->format('H:i') . ' WIB.';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $msg], 400);
                }
                Alert::warning('Belum Dibuka', $msg);
                return redirect($targetRedirect);
            }

            $presensi->hadir_datang = 'Hadir';
            $presensi->waktu_datang = $currentTime;
            $label = $sessionType === 'rapat' ? 'Rapat' : 'Datang';

            if ($selesaiDatang && $now->gt($selesaiDatang)) {
                $lateMinutes = (int) $selesaiDatang->diffInMinutes($now);
                $presensi->catatan_hadir_datang = 'Terlambat ' . $lateMinutes . ' menit (batas ' . $selesaiDatang->format('H:i') . ' WIB)';
                $msg = 'Absensi ' . $label . ' untuk "' . $sesi->nama_sesi . '" tercatat pada pukul ' . $currentTime . ' WIB (Terlambat ' . $lateMinutes . ' menit).';
            } else {
                $msg = 'Absensi ' . $label . ' untuk "' . $sesi->nama_sesi . '" berhasil dicatat otomatis pada pukul ' . $currentTime . ' WIB.';
            }
        } else {
            if ($alreadyPulang) {
                $msg = 'Anda sudah melakukan absensi pulang sebelumnya pada jam ' . ($presensi->waktu_pulang ?? '-') . ' WIB.';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $msg]);
                }
                Alert::warning('Info', $msg);
                return redirect($targetRedirect);
            }

            $mulaiPulang = $parseWindowTime($sesi->waktu_mulai_pulang);
            if ($mulaiPulang && $now->lt($mulaiPulang)) {
                $msg = 'Absensi Pulang untuk "' . $sesi->nama_sesi . '" baru dibuka pukul ' . $mulaiPulang->format('H:i') . ' WIB.';
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => $msg], 400);
                }
                Alert::warning('Belum Dibuka', $msg);
                return redirect($targetRedirect);
            }

            $presensi->hadir_pulang = 'Hadir';
            $presensi->waktu_pulang = $currentTime;
            $modeRecorded = 'pulang';
            $msg = 'Absensi Pulang untuk "' . $sesi->nama_sesi . '" berhasil dicatat otomatis pada pukul ' . $currentTime . ' WIB.';
        }

        $presensi->save();

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'user' => $authUser->name,
                'sesi' => $sesi->nama_sesi,
                'mode' => $modeRecorded,
                'waktu' => $currentTime,
            ]);
        }

        Alert::success('Berhasil', $msg);
        return redirect($targetRedirect);
    }

    /**
     * Toggle status aktif / tutup sesi presensi.
     */
    public function toggleStatus(Request $request, $id)
    {
        $authUser = Auth::user();
        if (!$authUser || (!$authUser->isAdmin() && !$authUser->isSuperAdmin() && !$authUser->isPimpinanRektorat() && !$authUser->isPimpinanUnit())) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk mengubah status sesi.'], 403);
        }

        $sesi = KepanitiaanSesiAbsensi::findOrFail($id);
        $sesi->is_active = !$sesi->is_active;
        $sesi->save();

        // Sync legacy status if legacy_slug exists
        if (!empty($sesi->legacy_slug)) {
            \App\Models\AbsensiSetting::setStatus($sesi->legacy_slug, $sesi->is_active);
        }

        $statusText = $sesi->is_active ? 'Aktif (Buka)' : 'Nonaktif (Tutup / Dikunci)';

        return response()->json([
            'success' => true,
            'is_active' => $sesi->is_active,
            'status_label' => $statusText,
            'message' => 'Status sesi "' . $sesi->nama_sesi . '" berhasil diubah menjadi ' . $statusText . '.',
        ]);
    }

    /**
     * Tampilkan layar QR Code Fullscreen (Mode Proyektor / Meja Registrasi Panitia).
     */
    public function qrDisplay($id)
    {
        $sesi = KepanitiaanSesiAbsensi::with(['kepanitiaan', 'presensis'])->findOrFail($id);
        $scanUrl = route('presensi.scan-proses', ['token' => $sesi->token]);
        $hadirDatangCount = $sesi->presensis->where('hadir_datang', 'Hadir')->count();
        $hadirPulangCount = $sesi->presensis->where('hadir_pulang', 'Hadir')->count();

        return view('pages.presensi.qr-display', compact('sesi', 'scanUrl', 'hadirDatangCount', 'hadirPulangCount'));
    }

    /**
     * Tambah sesi presensi baru pada suatu kepanitiaan.
     */
    public function storeSesi(Request $request, $kepanitiaanId)
    {
        $authUser = Auth::user();
        $kepanitiaan = Kepanitiaan::findOrFail($kepanitiaanId);

        // Check ownership, admin, or leadership
        $canManage = $authUser && (
            $authUser->isAdmin()
            || $authUser->isSuperAdmin()
            || $authUser->isPimpinanRektorat()
            || $authUser->isPimpinanUnit()
            || $kepanitiaan->user_id === $authUser->id
        );
        if (!$canManage) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
            }
            Alert::error('Akses Ditolak', 'Anda tidak memiliki izin mengelola sesi ini.');
            return redirect()->back();
        }

        $validated = $request->validate([
            'nama_sesi' => 'required|string|max:255',
            'jenis_absen' => 'required|in:datang_pulang,datang,pulang,rapat',
            'tanggal' => 'nullable|date',
            'waktu_mulai_datang' => 'nullable|string|max:10',
            'waktu_selesai_datang' => 'nullable|string|max:10',
            'waktu_mulai_pulang' => 'nullable|string|max:10',
            'waktu_selesai_pulang' => 'nullable|string|max:10',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['kepanitiaan_id'] = $kepanitiaan->id;
        $validated['token'] = Str::random(24);
        $validated['is_active'] = $request->has('is_active') ? (bool) $request->is_active : true;

        $sesi = KepanitiaanSesiAbsensi::create($validated);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Sesi presensi "' . $sesi->nama_sesi . '" berhasil ditambahkan.',
                'data' => $sesi,
            ]);
        }

        Alert::success('Berhasil', 'Sesi presensi "' . $sesi->nama_sesi . '" berhasil ditambahkan.');
        return redirect()->back();
    }

    /**
     * Update data sesi presensi.
     */
    public function updateSesi(Request $request, $id)
    {
        $authUser = Auth::user();
        $sesi = KepanitiaanSesiAbsensi::findOrFail($id);

        $canManage = $authUser && (
            $authUser->isAdmin()
            || $authUser->isSuperAdmin()
            || $authUser->isPimpinanRektorat()
            || $authUser->isPimpinanUnit()
            || $sesi->kepanitiaan?->user_id === $authUser->id
        );
        if (!$canManage) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
            }
            Alert::error('Akses Ditolak', 'Anda tidak memiliki izin mengubah sesi ini.');
            return redirect()->back();
        }

        $validated = $request->validate([
            'nama_sesi' => 'required|string|max:255',
            'jenis_absen' => 'required|in:datang_pulang,datang,pulang,rapat',
            'tanggal' => 'nullable|date',
            'waktu_mulai_datang' => 'nullable|string|max:10',
            'waktu_selesai_datang' => 'nullable|string|max:10',
            'waktu_mulai_pulang' => 'nullable|string|max:10',
            'waktu_selesai_pulang' => 'nullable|string|max:10',
            'is_active' => 'nullable|boolean',
        ]);

        if ($request->has('is_active')) {
            $validated['is_active'] = (bool) $request->is_active;
        }

        $sesi->update($validated);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Sesi presensi berhasil diperbarui.',
                'data' => $sesi,
            ]);
        }

        Alert::success('Berhasil', 'Sesi presensi berhasil diperbarui.');
        return redirect()->back();
    }

    /**
     * Hapus sesi presensi beserta seluruh data presensinya.
     */
    public function destroySesi(Request $request, $id)
    {
        $authUser = Auth::user();
        $sesi = KepanitiaanSesiAbsensi::with('kepanitiaan')->findOrFail($id);

        $canDelete = $authUser && ($authUser->isAdmin() || $authUser->isSuperAdmin() || $authUser->isSekretarisPanitia($sesi->kepanitiaan));

        if (!$canDelete) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak. Anda tidak memiliki izin menghapus sesi ini.'], 403);
            }
            Alert::error('Akses Ditolak', 'Anda tidak memiliki izin menghapus sesi ini.');
            return redirect()->back();
        }

        $namaSesi = $sesi->nama_sesi;
        $sesiId = $sesi->id;
        $sesi->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sesi presensi "' . $namaSesi . '" beserta datanya berhasil dihapus.',
                'deleted_session_ids' => [$sesiId],
            ]);
        }

        Alert::success('Berhasil', 'Sesi presensi "' . $namaSesi . '" berhasil dihapus.');
        return redirect()->back();
    }

    /**
     * Export data presensi suatu sesi ke Excel.
     */
    public function exportExcel($sesiId)
    {
        $sesiId = $this->resolveSesiId($sesiId);
        $authUser = Auth::user();
        $sesi = KepanitiaanSesiAbsensi::with(['kepanitiaan', 'presensis.user'])->findOrFail($sesiId);

        $canExport = $authUser && ($authUser->isAdmin() || $authUser->isSuperAdmin() || $authUser->isSekretarisPanitia($sesi->kepanitiaan));

        if (!$canExport) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengunduh rekap presensi ini.');
        }
        $eligibleUserIds = $this->eligibleUserIds($sesi);
        $usersQuery = User::query()->orderBy('name');
        if ($eligibleUserIds !== null) {
            $usersQuery->whereIn('id', $eligibleUserIds);
        }
        $users = $usersQuery->get();
        $presensis = $sesi->presensis()
            ->whereIn('user_id', $users->modelKeys())
            ->with('user')
            ->get()
            ->keyBy('user_id');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Presensi Sesi');

        // Header Title
        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'DAFTAR PRESENSI ' . strtoupper($sesi->nama_sesi));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $kepanitiaanNama = $sesi->kepanitiaan ? $sesi->kepanitiaan->uraian_tugas : '-';
        $sheet->mergeCells('A2:K2');
        $sheet->setCellValue('A2', 'Kepanitiaan: ' . $kepanitiaanNama . ' | Tanggal Sesi: ' . ($sesi->tanggal ? date('d-m-Y', strtotime($sesi->tanggal)) : '-'));
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Table Header
        $attendanceLabel = match ($sesi->jenis_absen) {
            'pulang' => 'PULANG',
            'rapat' => 'RAPAT',
            default => 'DATANG',
        };
        $statusColumn = $sesi->jenis_absen === 'pulang' ? 'hadir_pulang' : 'hadir_datang';
        $timeColumn = $sesi->jenis_absen === 'pulang' ? 'waktu_pulang' : 'waktu_datang';
        $noteColumn = $sesi->jenis_absen === 'pulang' ? 'catatan_hadir_pulang' : 'catatan_hadir_datang';
        $headers = [
            'A4' => 'NO',
            'B4' => 'TANGGAL',
            'C4' => 'NAMA PEGAWAI',
            'D4' => 'NIDN / NIP',
            'E4' => 'JABATAN',
            'F4' => 'UNIT KERJA',
            'G4' => 'STATUS ' . $attendanceLabel,
            'H4' => 'WAKTU ABSEN',
            'I4' => '',
            'J4' => '',
            'K4' => 'CATATAN',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A4:K4')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A4:K4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('1E3A8A');
        $sheet->getStyle('A4:K4')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(4)->setRowHeight(28);

        $rowNum = 5;
        $no = 1;
        foreach ($users as $user) {
            $p = $presensis->get($user->id);
            $sheet->setCellValue('A' . $rowNum, $no++);
            $sheet->setCellValue('B' . $rowNum, $p && $p->created_at ? $p->created_at->format('d/m/Y') : '-');
            $sheet->setCellValue('C' . $rowNum, $user->name ?? '-');
            $sheet->setCellValue('D' . $rowNum, $user->nidn ?? '-');
            $sheet->setCellValue('E' . $rowNum, $user->jabatan ?? '-');
            $sheet->setCellValue('F' . $rowNum, $user->unit ?? '-');
            $status = $p?->{$statusColumn};
            $sheet->setCellValue('G' . $rowNum, (!empty($status) && $status !== '-') ? $status : 'Belum Absen');
            $sheet->setCellValue('H' . $rowNum, (!empty($status) && $status !== '-') ? ($p?->{$timeColumn} ?? '-') : '-');
            $sheet->setCellValue('I' . $rowNum, '');
            $sheet->setCellValue('J' . $rowNum, '');
            $sheet->setCellValue('K' . $rowNum, $p?->{$noteColumn} ?: '-');

            $sheet->getStyle('A' . $rowNum . ':B' . $rowNum)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $rowNum . ':J' . $rowNum)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            $rowNum++;
        }

        $lastRow = max(5, $rowNum - 1);
        $tableRange = 'A4:K' . $lastRow;
        $sheet->getStyle($tableRange)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
            ->getColor()->setRGB('CCCCCC');

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $safeTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', $sesi->nama_sesi);
        $filename = 'Presensi_' . $safeTitle . '_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Helper resolve ID dari slug URL tanpa mengubah database
     */
    protected function resolveSesiId($id): int
    {
        if (!is_numeric($id)) {
            if (preg_match('/-(\d+)$/', $id, $matches)) {
                return (int) $matches[1];
            }
            if (preg_match('/^sesi-(\d+)$/', $id, $matches)) {
                return (int) $matches[1];
            }
        }
        return (int) $id;
    }

    /**
     * Display dedicated attendance page for a session (Data Absensi).
     */
    public function showSesi($id)
    {
        $id = $this->resolveSesiId($id);
        KepanitiaanSesiAbsensi::deleteWithoutKepanitiaan();
        $authUser = Auth::user();
        if (!$authUser) {
            Alert::error('Akses Ditolak', 'Silakan login terlebih dahulu.');
            return redirect()->route('login');
        }

        $sesi = KepanitiaanSesiAbsensi::with('kepanitiaan')->findOrFail($id);
        $statusField = $sesi->jenis_absen === 'pulang' ? 'hadir_pulang' : 'hadir_datang';
        $attendanceLabel = match ($sesi->jenis_absen) {
            'pulang' => 'Absen Pulang',
            'rapat' => 'Absen Rapat',
            default => 'Absen Datang',
        };
        $eligibleUserIds = $this->eligibleUserIds($sesi);
        $linkedSk = $sesi->jenis_absen === 'rapat' ? $this->resolveSkForSession($sesi) : null;
        $isSekretarisOrAdmin = $authUser->isAdmin() || $authUser->isSuperAdmin() || $authUser->isSekretarisPanitia($sesi->kepanitiaan);

        if ($isSekretarisOrAdmin) {
            $usersQuery = User::query();
            $presensiQuery = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $id);
            if ($eligibleUserIds !== null) {
                $usersQuery->whereIn('id', $eligibleUserIds);
                $presensiQuery->whereIn('user_id', $eligibleUserIds);
            }
            $totalUsers = $usersQuery->count();
            $attendedUserIds = (clone $presensiQuery)
                ->whereNotNull($statusField)->pluck('user_id')->toArray();

            $totalSudahAbsen = count($attendedUserIds);
            $totalBelumAbsen = max(0, $totalUsers - $totalSudahAbsen);

            $totalPresensi = (clone $presensiQuery)->count();
            $totalHadirDatang = (clone $presensiQuery)->where($statusField, 'Hadir')->count();
            $totalHadirPulang = 0;
            $totalIzinSakit = (clone $presensiQuery)->whereIn($statusField, ['Izin', 'Sakit', 'Alpha'])->count();

            $totalLengkap = (clone $presensiQuery)->whereNotNull($statusField)->count();
            $totalBelumPulang = 0;
            $totalBelumDatang = 0;
        } else {
            // Pengguna selain admin dan sekretaris panitia: hanya melihat data presensi diri sendiri
            $myPresensi = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $id)
                ->where('user_id', $authUser->id)
                ->first();
            if ($eligibleUserIds !== null && !in_array((int) $authUser->id, $eligibleUserIds, true)) {
                $myPresensi = null;
            }

            $isAttended = $myPresensi && !empty($myPresensi->{$statusField});
            $totalUsers = $eligibleUserIds === null || in_array((int) $authUser->id, $eligibleUserIds, true) ? 1 : 0;
            $totalSudahAbsen = $isAttended ? 1 : 0;
            $totalBelumAbsen = max(0, $totalUsers - $totalSudahAbsen);
            $totalPresensi = $totalSudahAbsen;
            $totalHadirDatang = ($myPresensi && $myPresensi->{$statusField} === 'Hadir') ? 1 : 0;
            $totalHadirPulang = 0;
            $totalIzinSakit = ($myPresensi && in_array($myPresensi->{$statusField}, ['Izin', 'Sakit', 'Alpha'])) ? 1 : 0;
            $totalLengkap = $isAttended ? 1 : 0;
            $totalBelumPulang = 0;
            $totalBelumDatang = 0;
        }

        $canManage = $isSekretarisOrAdmin;
        $usersQuery = User::orderBy('name', 'asc');
        if ($eligibleUserIds !== null) {
            $usersQuery->whereIn('id', $eligibleUserIds);
        }
        $users = $isSekretarisOrAdmin
            ? $usersQuery->get()
            : collect([$authUser])->filter(fn (User $user) =>
                $eligibleUserIds === null || in_array((int) $user->id, $eligibleUserIds, true)
            );
        $linkedMemberCount = is_array($eligibleUserIds) ? count($eligibleUserIds) : null;
        $skMembers = collect($linkedSk?->hasil_ekstraksi ?? []);
        $totalSkMembers = $linkedSk ? $skMembers->count() : null;
        $unmatchedSkMembers = $skMembers
            ->filter(fn ($member) => empty($member['user_id']))
            ->values();
        $isEligibleMember = $eligibleUserIds === null || in_array((int) $authUser->id, $eligibleUserIds, true);
        $allSesis = KepanitiaanSesiAbsensi::orderBy('tanggal', 'desc')->orderBy('id', 'asc')->get();

        return view('pages.presensi.show', compact(
            'sesi',
            'linkedSk',
            'linkedMemberCount',
            'totalSkMembers',
            'unmatchedSkMembers',
            'isEligibleMember',
            'attendanceLabel',
            'isSekretarisOrAdmin',
            'canManage',
            'totalUsers',
            'totalSudahAbsen',
            'totalBelumAbsen',
            'totalLengkap',
            'totalBelumPulang',
            'totalBelumDatang',
            'totalPresensi',
            'totalHadirDatang',
            'totalHadirPulang',
            'totalIzinSakit',
            'users',
            'allSesis'
        ));
    }

    /**
     * Get DataTables JSON data for the session attendance list with filter support.
     */
    public function getSesiData(Request $request, $id)
    {
        $id = $this->resolveSesiId($id);
        $authUser = Auth::user();
        if (!$authUser) {
            return response()->json(['error' => 'Akses ditolak. Silakan login.'], 401);
        }

        $sesi = KepanitiaanSesiAbsensi::with('kepanitiaan')->findOrFail($id);
        $isSekretarisOrAdmin = $authUser->isAdmin() || $authUser->isSuperAdmin() || $authUser->isSekretarisPanitia($sesi->kepanitiaan);
        $canManage = $isSekretarisOrAdmin;
        $eligibleUserIds = $this->eligibleUserIds($sesi);

        $filter = $request->query('filter', 'all');
        $statusColumn = $sesi->jenis_absen === 'pulang' ? 'hadir_pulang' : 'hadir_datang';
        $timeColumn = $sesi->jenis_absen === 'pulang' ? 'waktu_pulang' : 'waktu_datang';
        $noteColumn = $sesi->jenis_absen === 'pulang' ? 'catatan_hadir_pulang' : 'catatan_hadir_datang';

        $query = User::query()
            ->leftJoin('kepanitiaan_presensis', function ($join) use ($id) {
                $join->on('users.id', '=', 'kepanitiaan_presensis.user_id')
                     ->where('kepanitiaan_presensis.kepanitiaan_sesi_absensi_id', '=', $id);
            })
            ->select([
                'users.id as user_id',
                'users.name as user_name',
                'users.nidn as user_nidn',
                'users.jabatan as user_jabatan',
                'users.unit as user_unit',
                'kepanitiaan_presensis.id as presensi_id',
                'kepanitiaan_presensis.hadir_datang',
                'kepanitiaan_presensis.waktu_datang',
                'kepanitiaan_presensis.hadir_pulang',
                'kepanitiaan_presensis.waktu_pulang',
                'kepanitiaan_presensis.catatan_hadir_datang',
                'kepanitiaan_presensis.catatan_hadir_pulang',
                'kepanitiaan_presensis.bukti_izin',
                'kepanitiaan_presensis.created_at as presensi_created_at',
            ]);
        if ($eligibleUserIds !== null) {
            $query->whereIn('users.id', $eligibleUserIds);
        }

        // Filter status kehadiran
        if ($filter === 'sudah') {
            $query->whereNotNull('kepanitiaan_presensis.' . $statusColumn);
        } elseif ($filter === 'belum') {
            $query->whereNull('kepanitiaan_presensis.' . $statusColumn);
        } elseif ($filter === 'sudah_lengkap') {
            $query->whereNotNull('kepanitiaan_presensis.' . $statusColumn);
        } elseif ($filter === 'sudah_datang') {
            $query->whereNotNull('kepanitiaan_presensis.' . $statusColumn);
        } elseif ($filter === 'sudah_pulang') {
            $query->whereNotNull('kepanitiaan_presensis.' . $statusColumn);
        } elseif ($filter === 'belum_pulang') {
            $query->whereNull('kepanitiaan_presensis.' . $statusColumn);
        } elseif ($filter === 'belum_datang') {
            $query->whereNull('kepanitiaan_presensis.' . $statusColumn);
        } elseif ($filter === 'belum_semua') {
            $query->whereNull('kepanitiaan_presensis.' . $statusColumn);
        }

        // HANYA ADMIN DAN SEKRETARIS PANITIA YANG BISA MELIHAT SEMUA PEGAWAI.
        // PENGGUNA LAIN HANYA BISA MELIHAT DATA DIRINYA SENDIRI:
        if (!$isSekretarisOrAdmin) {
            $query->where('users.id', $authUser->id);
        }

        return DataTables::of($query)
            ->filter(function ($query) use ($request) {
                if ($search = $request->input('search.value')) {
                    $query->where(function ($q) use ($search) {
                        $q->where('users.name', 'LIKE', "%{$search}%")
                          ->orWhere('users.nidn', 'LIKE', "%{$search}%")
                          ->orWhere('users.jabatan', 'LIKE', "%{$search}%")
                          ->orWhere('users.unit', 'LIKE', "%{$search}%")
                          ->orWhere('kepanitiaan_presensis.catatan_hadir_datang', 'LIKE', "%{$search}%")
                          ->orWhere('kepanitiaan_presensis.catatan_hadir_pulang', 'LIKE', "%{$search}%")
                          ->orWhere('kepanitiaan_presensis.hadir_datang', 'LIKE', "%{$search}%")
                          ->orWhere('kepanitiaan_presensis.hadir_pulang', 'LIKE', "%{$search}%");
                    });
                }
            }, true)
            ->filterColumn('user_info', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('users.name', 'LIKE', "%{$keyword}%")
                      ->orWhere('users.nidn', 'LIKE', "%{$keyword}%")
                      ->orWhere('users.jabatan', 'LIKE', "%{$keyword}%")
                      ->orWhere('users.unit', 'LIKE', "%{$keyword}%");
                });
            })
            ->filterColumn('user_name', function ($query, $keyword) {
                $query->where('users.name', 'LIKE', "%{$keyword}%");
            })
            ->filterColumn('user_jabatan', function ($query, $keyword) {
                $query->where('users.jabatan', 'LIKE', "%{$keyword}%");
            })
            ->filterColumn('status_datang', function ($query, $keyword) use ($statusColumn) {
                $query->where('kepanitiaan_presensis.' . $statusColumn, 'LIKE', "%{$keyword}%");
            })
            ->filterColumn('hadir_datang', function ($query, $keyword) use ($statusColumn) {
                $query->where('kepanitiaan_presensis.' . $statusColumn, 'LIKE', "%{$keyword}%");
            })
            ->filterColumn('status_pulang', function ($query, $keyword) use ($statusColumn) {
                $query->where('kepanitiaan_presensis.' . $statusColumn, 'LIKE', "%{$keyword}%");
            })
            ->filterColumn('hadir_pulang', function ($query, $keyword) use ($statusColumn) {
                $query->where('kepanitiaan_presensis.' . $statusColumn, 'LIKE', "%{$keyword}%");
            })
            ->orderColumn('user_info', function ($query, $direction) {
                $query->orderBy('users.name', $direction);
            })
            ->orderColumn('status_datang', function ($query, $direction) use ($statusColumn) {
                $query->orderBy('kepanitiaan_presensis.' . $statusColumn, $direction);
            })
            ->orderColumn('status_pulang', function ($query, $direction) use ($statusColumn) {
                $query->orderBy('kepanitiaan_presensis.' . $statusColumn, $direction);
            })
            ->orderColumn('tanggal', function ($query, $direction) {
                $query->orderBy('kepanitiaan_presensis.created_at', $direction);
            })
            ->addIndexColumn()
            ->addColumn('checkbox', function ($row) use ($canManage) {
                if (!$canManage) {
                    return '<span class="text-muted small">&bull;</span>';
                }
                return '<div class="form-check d-flex justify-content-center m-0">'
                     . '<input type="checkbox" class="form-check-input check-row-presensi" '
                     . 'value="' . $row->user_id . '" '
                     . 'data-presensi-id="' . ($row->presensi_id ?? '') . '" '
                     . 'data-user-name="' . e($row->user_name) . '" '
                     . 'data-hadir-datang="' . ($row->hadir_datang ?? '') . '" '
                     . 'data-hadir-pulang="' . ($row->hadir_pulang ?? '') . '" '
                     . 'style="cursor: pointer; width: 17px; height: 17px;">'
                     . '</div>';
            })
            ->addColumn('tanggal', function ($row) use ($sesi) {
                $createdAt = $row->presensi_created_at ? \Carbon\Carbon::parse($row->presensi_created_at) : ($sesi->tanggal ? \Carbon\Carbon::parse($sesi->tanggal) : null);
                if (!$createdAt) {
                    return '<span class="text-muted">-</span>';
                }
                $hari = $createdAt->translatedFormat('l');
                $tgl = $createdAt->format('d/m/Y');
                return '<div class="fw-bold text-dark text-nowrap">' . $hari . '</div><small class="text-muted text-nowrap"><i class="bi bi-calendar3 text-primary me-1"></i>' . $tgl . '</small>';
            })
            ->addColumn('user_info', function ($row) {
                $html = '<div>';
                $html .= '<div class="fw-bold text-dark" style="font-size: 0.9rem;">' . e($row->user_name) . '</div>';
                $html .= '<small class="text-muted" style="font-size: 0.76rem;">' . e($row->user_jabatan ?? '-') . ' &bull; ' . e($row->user_unit ?? '-') . '</small>';
                $html .= '</div>';
                return $html;
            })
            ->addColumn('status_datang', function ($row) use ($statusColumn, $timeColumn) {
                $statusValue = $row->{$statusColumn};
                $timeValue = $row->{$timeColumn};
                $status = (!empty($statusValue) && $statusValue !== '-') ? $statusValue : 'Belum Absen';
                $color = match ($status) {
                    'Hadir' => 'bg-success',
                    'Izin' => 'bg-warning text-dark',
                    'Sakit' => 'bg-info text-dark',
                    'Alpha' => 'bg-danger',
                    default => 'bg-secondary',
                };
                $time = (!empty($statusValue) && $statusValue !== '-' && $timeValue) ? '<div class="small text-muted mt-0.5"><i class="bi bi-clock me-1"></i>' . substr($timeValue, 0, 5) . ' WIB</div>' : '';
                return '<span class="badge ' . $color . '">' . $status . '</span>' . $time;
            })
            ->addColumn('status_pulang', function ($row) {
                $status = (!empty($row->hadir_pulang) && $row->hadir_pulang !== '-') ? $row->hadir_pulang : 'Belum Absen';
                $color = match ($status) {
                    'Hadir' => 'bg-success',
                    'Izin' => 'bg-warning text-dark',
                    'Sakit' => 'bg-info text-dark',
                    'Alpha' => 'bg-danger',
                    default => 'bg-secondary',
                };
                $time = (!empty($row->hadir_pulang) && $row->hadir_pulang !== '-' && $row->waktu_pulang) ? '<div class="small text-muted mt-0.5"><i class="bi bi-clock me-1"></i>' . substr($row->waktu_pulang, 0, 5) . ' WIB</div>' : '';
                return '<span class="badge ' . $color . '">' . $status . '</span>' . $time;
            })
            ->addColumn('catatan_col', function ($row) use ($noteColumn) {
                $txt = $row->{$noteColumn} ?: '-';
                $bukti = '';
                if (!empty($row->bukti_izin)) {
                    $url = asset('storage/' . $row->bukti_izin);
                    $bukti = '<br><a href="' . $url . '" target="_blank" class="badge bg-light text-primary border mt-1"><i class="bi bi-paperclip me-1"></i>Bukti Izin</a>';
                }
                return '<small class="text-secondary">' . e($txt) . '</small>' . $bukti;
            })
            ->addColumn('actions', function ($row) use ($canManage, $authUser, $statusColumn, $timeColumn, $noteColumn) {
                if (!$canManage) {
                    if ($row->user_id === $authUser->id) {
                        return '<span class="badge bg-light text-primary border" style="font-size: 0.75rem;">Data Saya</span>';
                    }
                    return '<span class="text-muted small">-</span>';
                }

                $editData = htmlspecialchars(json_encode([
                    'id' => $row->presensi_id,
                    'user_id' => $row->user_id,
                    'user_name' => $row->user_name,
                    'hadir_datang' => $row->{$statusColumn},
                    'waktu_datang' => $row->{$timeColumn} ? substr($row->{$timeColumn}, 0, 5) : '',
                    'hadir_pulang' => null,
                    'waktu_pulang' => '',
                    'catatan' => $row->{$noteColumn},
                ]), ENT_QUOTES, 'UTF-8');

                $btn = '<div class="d-inline-flex gap-1">';
                $btn .= '<button type="button" class="btn btn-sm btn-outline-primary" style="padding: 4px 8px;" onclick="window.editPresensiRow(' . $editData . ')" title="Ubah Data Presensi"><i class="bi bi-pencil"></i></button>';
                if ($row->presensi_id) {
                    $btn .= '<button type="button" class="btn btn-sm btn-outline-danger" style="padding: 4px 8px;" onclick="window.deletePresensiRow(' . $row->presensi_id . ')" title="Hapus Data"><i class="bi bi-trash"></i></button>';
                }
                $btn .= '</div>';
                return $btn;
            })
            ->rawColumns(['checkbox', 'tanggal', 'user_info', 'status_datang', 'status_pulang', 'catatan_col', 'actions'])
            ->make(true);
    }

    /**
     * Store or update manual attendance record for an employee.
     */
    public function storeManualPresensi(Request $request, $id)
    {
        $authUser = Auth::user();
        $sesi = KepanitiaanSesiAbsensi::with('kepanitiaan')->findOrFail($id);
        $canManage = $authUser && ($authUser->isAdmin() || $authUser->isSuperAdmin() || $authUser->isSekretarisPanitia($sesi->kepanitiaan));

        if (!$canManage) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'hadir_datang' => 'nullable|string|in:Hadir,Izin,Sakit,Alpha,reset',
            'waktu_datang' => 'nullable',
            'hadir_pulang' => 'nullable|string|in:Hadir,Izin,Sakit,Alpha,reset',
            'waktu_pulang' => 'nullable',
            'catatan' => 'nullable|string|max:500',
        ]);

        if (!$this->isEligibleForSession($sesi, (int) $request->input('user_id'))) {
            return response()->json([
                'success' => false,
                'message' => 'Pegawai yang dipilih bukan anggota SK Kepanitiaan untuk sesi rapat ini.',
            ], 422);
        }

        $presensi = KepanitiaanPresensi::firstOrNew([
            'kepanitiaan_sesi_absensi_id' => $sesi->id,
            'user_id' => $request->user_id,
        ]);

        $statusColumn = $sesi->jenis_absen === 'pulang' ? 'hadir_pulang' : 'hadir_datang';
        $timeColumn = $sesi->jenis_absen === 'pulang' ? 'waktu_pulang' : 'waktu_datang';
        $noteColumn = $sesi->jenis_absen === 'pulang' ? 'catatan_hadir_pulang' : 'catatan_hadir_datang';

        if ($request->has('hadir_datang')) {
            if ($request->hadir_datang === 'reset' || empty($request->hadir_datang)) {
                $presensi->{$statusColumn} = null;
                $presensi->{$timeColumn} = null;
            } else {
                $presensi->{$statusColumn} = $request->hadir_datang;
                $presensi->{$timeColumn} = $request->waktu_datang ?: now()->format('H:i');
            }
        }
        if ($request->filled('catatan')) {
            $presensi->{$noteColumn} = $request->catatan;
        }

        $presensi->save();

        return response()->json([
            'success' => true,
            'message' => 'Data presensi berhasil disimpan.',
        ]);
    }

    /**
     * Bulk update presensi datang & pulang for selected employees.
     */
    public function bulkUpdatePresensi(Request $request, $id)
    {
        $authUser = Auth::user();
        $sesi = KepanitiaanSesiAbsensi::with('kepanitiaan')->findOrFail($id);
        $canManage = $authUser && ($authUser->isAdmin() || $authUser->isSuperAdmin() || $authUser->isSekretarisPanitia($sesi->kepanitiaan));

        if (!$canManage) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $selectAll = filter_var($request->input('select_all'), FILTER_VALIDATE_BOOLEAN);
        $filter = $request->input('filter', 'all');
        $statusColumn = $sesi->jenis_absen === 'pulang' ? 'hadir_pulang' : 'hadir_datang';
        $eligibleUserIds = $this->eligibleUserIds($sesi);

        if ($selectAll) {
            $userQuery = User::query();
            if ($eligibleUserIds !== null) {
                $userQuery->whereIn('id', $eligibleUserIds);
            }
            // Apply filtering logic identical to DataTables query
            if ($filter === 'sudah') {
                $attendedUserIds = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $sesi->id)
                    ->whereNotNull($statusColumn)->pluck('user_id')->toArray();
                $userQuery->whereIn('id', $attendedUserIds);
            } elseif ($filter === 'belum') {
                $attendedUserIds = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $sesi->id)
                    ->whereNotNull($statusColumn)->pluck('user_id')->toArray();
                $userQuery->whereNotIn('id', $attendedUserIds);
            } elseif ($filter === 'sudah_lengkap') {
                $ids = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $sesi->id)
                    ->whereNotNull('hadir_datang')->whereNotNull('hadir_pulang')
                    ->pluck('user_id')->toArray();
                $userQuery->whereIn('id', $ids);
            } elseif ($filter === 'sudah_datang') {
                $ids = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $sesi->id)
                    ->whereNotNull('hadir_datang')
                    ->pluck('user_id')->toArray();
                $userQuery->whereIn('id', $ids);
            } elseif ($filter === 'sudah_pulang') {
                $ids = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $sesi->id)
                    ->whereNotNull('hadir_pulang')
                    ->pluck('user_id')->toArray();
                $userQuery->whereIn('id', $ids);
            } elseif ($filter === 'belum_pulang') {
                $ids = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $sesi->id)
                    ->whereNotNull('hadir_datang')->whereNull('hadir_pulang')
                    ->pluck('user_id')->toArray();
                $userQuery->whereIn('id', $ids);
            } elseif ($filter === 'belum_datang') {
                $ids = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $sesi->id)
                    ->whereNull('hadir_datang')->whereNotNull('hadir_pulang')
                    ->pluck('user_id')->toArray();
                $userQuery->whereIn('id', $ids);
            }

            $userIds = $userQuery->pluck('id')->toArray();
            if (empty($userIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada data pegawai yang sesuai dengan kriteria filter saat ini.'
                ], 422);
            }
        } else {
            $request->validate([
                'user_ids' => 'required|array|min:1',
                'user_ids.*' => 'required|exists:users,id',
            ]);
            $userIds = $request->user_ids;
            if ($eligibleUserIds !== null && array_diff(array_map('intval', $userIds), $eligibleUserIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilihan memuat pegawai yang bukan anggota SK Kepanitiaan untuk sesi rapat ini.',
                ], 422);
            }
        }

        $request->validate([
            'update_datang' => 'nullable',
            'hadir_datang' => 'nullable|string|in:Hadir,Izin,Sakit,Alpha,reset',
            'waktu_datang' => 'nullable|string',
            'update_pulang' => 'nullable',
            'hadir_pulang' => 'nullable|string|in:Hadir,Izin,Sakit,Alpha,reset',
            'waktu_pulang' => 'nullable|string',
            'update_catatan' => 'nullable',
            'catatan' => 'nullable|string|max:500',
        ]);

        $updateDatang = filter_var($request->input('update_datang'), FILTER_VALIDATE_BOOLEAN);
        $updatePulang = filter_var($request->input('update_pulang'), FILTER_VALIDATE_BOOLEAN);
        $updateCatatan = filter_var($request->input('update_catatan'), FILTER_VALIDATE_BOOLEAN);
        $applyToAllActive = filter_var($request->input('apply_to_all_active'), FILTER_VALIDATE_BOOLEAN);

        if (!$updateDatang && !$updatePulang && !$updateCatatan) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan pilih opsi yang ingin diubah (Centang Datang, Pulang, atau Catatan).'
            ], 422);
        }

        $nowTime = now()->format('H:i');
        $hadirDatang = $request->input('hadir_datang');
        $waktuDatang = $request->input('waktu_datang') ?: $nowTime;
        $hadirPulang = $request->input('hadir_pulang');
        $waktuPulang = $request->input('waktu_pulang') ?: $nowTime;
        $catatan = $request->input('catatan');

        $targetSessions = $applyToAllActive
            ? KepanitiaanSesiAbsensi::with('kepanitiaan')->where('is_active', true)->where('jenis_absen', $sesi->jenis_absen)->get()
            : collect([$sesi]);

        if ($targetSessions->isEmpty()) {
            $targetSessions = collect([$sesi]);
        }

        DB::beginTransaction();
        try {
            foreach ($targetSessions as $targetSess) {
                $targetEligibleUserIds = $this->eligibleUserIds($targetSess);
                $targetUserIds = $targetEligibleUserIds === null
                    ? $userIds
                    : array_values(array_intersect(array_map('intval', $userIds), $targetEligibleUserIds));
                foreach ($targetUserIds as $uId) {
                    $targetStatusColumn = $targetSess->jenis_absen === 'pulang' ? 'hadir_pulang' : 'hadir_datang';
                    $targetTimeColumn = $targetSess->jenis_absen === 'pulang' ? 'waktu_pulang' : 'waktu_datang';
                    $targetNoteColumn = $targetSess->jenis_absen === 'pulang' ? 'catatan_hadir_pulang' : 'catatan_hadir_datang';
                    $presensi = KepanitiaanPresensi::firstOrNew([
                        'kepanitiaan_sesi_absensi_id' => $targetSess->id,
                        'user_id' => $uId,
                    ]);

                    if ($updateDatang || $updatePulang) {
                        $statusValue = $hadirDatang ?: $hadirPulang;
                        $timeValue = $hadirDatang ? $waktuDatang : $waktuPulang;
                        if ($statusValue === 'reset' || empty($statusValue)) {
                            $presensi->{$targetStatusColumn} = null;
                            $presensi->{$targetTimeColumn} = null;
                        } else {
                            $presensi->{$targetStatusColumn} = $statusValue;
                            $presensi->{$targetTimeColumn} = $timeValue;
                        }
                    }

                    if ($updateCatatan) {
                        $presensi->{$targetNoteColumn} = $catatan;
                    }

                    $presensi->save();
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal memperbarui presensi massal: ' . $e->getMessage()], 500);
        }

        // Fresh statistics calculation for current session
        $statsUserQuery = User::query();
        $statsPresensiQuery = KepanitiaanPresensi::where('kepanitiaan_sesi_absensi_id', $id);
        if ($eligibleUserIds !== null) {
            $statsUserQuery->whereIn('id', $eligibleUserIds);
            $statsPresensiQuery->whereIn('user_id', $eligibleUserIds);
        }
        $totalUsers = $statsUserQuery->count();
        $attendedUserIds = (clone $statsPresensiQuery)->whereNotNull($statusColumn)->pluck('user_id')->toArray();

        $totalSudahAbsen = count($attendedUserIds);
        $totalBelumAbsen = max(0, $totalUsers - $totalSudahAbsen);

        $totalPresensi = (clone $statsPresensiQuery)->count();
        $totalHadirDatang = (clone $statsPresensiQuery)->where($statusColumn, 'Hadir')->count();
        $totalHadirPulang = 0;
        $totalIzinSakit = (clone $statsPresensiQuery)->whereIn($statusColumn, ['Izin', 'Sakit', 'Alpha'])->count();

        $totalLengkap = (clone $statsPresensiQuery)->whereNotNull($statusColumn)->count();
        $totalBelumPulang = 0;
        $totalBelumDatang = 0;

        $msg = $applyToAllActive
            ? 'Berhasil memperbarui data presensi untuk ' . count($userIds) . ' pegawai serentak pada ' . $targetSessions->count() . ' sesi absensi yang aktif.'
            : 'Berhasil memperbarui data presensi untuk ' . count($userIds) . ' pegawai terpilih.';

        return response()->json([
            'success' => true,
            'message' => $msg,
            'stats' => [
                'total_presensi' => $totalPresensi,
                'hadir_datang' => $totalHadirDatang,
                'hadir_pulang' => $totalHadirPulang,
                'izin_sakit' => $totalIzinSakit,
                'total_users' => $totalUsers,
                'sudah_absen' => $totalSudahAbsen,
                'belum_absen' => $totalBelumAbsen,
                'lengkap' => $totalLengkap,
                'belum_pulang' => $totalBelumPulang,
                'belum_datang' => $totalBelumDatang,
            ]
        ]);
    }

    private function eligibleUserIds(KepanitiaanSesiAbsensi $sesi): ?array
    {
        if ($sesi->jenis_absen !== 'rapat') {
            return null;
        }

        $sk = $this->resolveSkForSession($sesi);
        if (!$sk) {
            return [];
        }

        $userIds = collect($sk->hasil_ekstraksi ?? [])
            ->pluck('user_id')
            ->filter(fn ($userId) => is_numeric($userId) && (int) $userId > 0)
            ->map(fn ($userId) => (int) $userId)
            ->unique()
            ->values()
            ->all();

        return empty($userIds)
            ? []
            : User::whereIn('id', $userIds)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function isEligibleForSession(KepanitiaanSesiAbsensi $sesi, int $userId): bool
    {
        $eligibleUserIds = $this->eligibleUserIds($sesi);

        return $eligibleUserIds === null || in_array($userId, $eligibleUserIds, true);
    }

    private function resolveSkForSession(KepanitiaanSesiAbsensi $sesi): ?SkKepanitiaan
    {
        if ($sesi->jenis_absen !== 'rapat') {
            return null;
        }

        $sesi->loadMissing('kepanitiaan');
        $activityName = $sesi->kepanitiaan?->uraian_tugas;
        if (!$activityName) {
            return null;
        }

        $activityTokens = $this->committeeNameTokens($activityName);
        if (count($activityTokens) < 2) {
            return null;
        }

        $matches = SkKepanitiaan::query()->get(['id', 'nama_kepanitiaan'])
            ->map(function (SkKepanitiaan $sk) use ($activityTokens) {
                $skTokens = $this->committeeNameTokens($sk->nama_kepanitiaan);
                $sharedTokens = array_intersect($activityTokens, $skTokens);
                $shorterTokenCount = min(count($activityTokens), count($skTokens));

                if ($shorterTokenCount < 2 || count($sharedTokens) !== $shorterTokenCount) {
                    return null;
                }

                return ['id' => $sk->id, 'score' => count($sharedTokens)];
            })
            ->filter()
            ->sortByDesc('score')
            ->values();

        if ($matches->isEmpty()) {
            return null;
        }

        if ($matches->count() > 1 && $matches[0]['score'] === $matches[1]['score']) {
            return null;
        }

        return SkKepanitiaan::find($matches[0]['id']);
    }

    private function committeeNameTokens(string $name): array
    {
        $ignoredWords = [
            'rapat', 'panitia', 'kepanitiaan', 'pembentukan', 'pelaksanaan', 'penyelenggaraan',
            'kegiatan', 'susunan', 'surat', 'keputusan', 'sk', 'universitas', 'ibnu', 'sina',
            'batam', 'tahun', 'akademik', 'periode', 'tim', 'dan', 'untuk', 'tentang', 'dalam',
        ];
        $normalizedName = Str::ascii(Str::lower($name));
        $tokens = preg_split('/[^a-z0-9]+/', $normalizedName, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $tokens,
            fn (string $token) => !in_array($token, $ignoredWords, true)
        )));
    }

    /**
     * Delete a single attendance record.
     */
    public function destroyPresensi($id)
    {
        $authUser = Auth::user();
        $presensi = KepanitiaanPresensi::with('sesiAbsensi.kepanitiaan')->findOrFail($id);
        $sesi = $presensi->sesiAbsensi;
        $canManage = $authUser && ($authUser->isAdmin() || $authUser->isSuperAdmin() || $authUser->isSekretarisPanitia($sesi?->kepanitiaan));

        if (!$canManage) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }
        if ($presensi->bukti_izin && Storage::disk('public')->exists($presensi->bukti_izin)) {
            Storage::disk('public')->delete($presensi->bukti_izin);
        }
        $presensi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data presensi berhasil dihapus.',
        ]);
    }
}
