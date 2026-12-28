<?php

namespace App\Http\Controllers;

use App\Helpers\KinerjaWaktuHelper;
use App\Models\Kegiatan;
use App\Models\StandarJamKerja;
use App\Models\User;
use App\Traits\ManagesKegiatanLifecycle;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PemantauanStaffController extends Controller
{
    use ManagesKegiatanLifecycle;
    /**
     * Tampilan utama Pemantauan Staff sesuai struktur OTK.
     */
    public function index(Request $request, $slug = null)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $isAjax = $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';

        // Redirect query string biasa (?bulan=X&tahun=Y) ke clean slug URL tanpa DB (hanya jika non-AJAX)
        if (!$isAjax && empty($slug) && ($request->has('bulan') || $request->has('tahun'))) {
            $b = (int) $request->input('bulan', now()->month);
            $y = (int) $request->input('tahun', now()->year);
            if ($b < 1 || $b > 12) $b = now()->month;
            if ($y < 2020 || $y > 2035) $y = now()->year;

            $slugUrl = url('pemantauan-staff/' . $this->getSlugPeriode($b, $y));
            $params = $request->except(['bulan', 'tahun']);
            if (!empty($params)) {
                $slugUrl .= '?' . http_build_query($params);
            }
            return redirect($slugUrl);
        }

        // Tentukan Bulan & Tahun terpilih dari slug jika ada
        $bulan = now()->month;
        $tahun = now()->year;
        if (!empty($slug)) {
            $parsed = $this->parseSlugPeriode($slug);
            if ($parsed) {
                $bulan = $parsed['bulan'];
                $tahun = $parsed['tahun'];
            }
        } else {
            $bulan = (int) $request->input('bulan', now()->month);
            $tahun = (int) $request->input('tahun', now()->year);
        }

        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }
        if ($tahun < 2020 || $tahun > 2035) {
            $tahun = now()->year;
        }

        $dateCarbon = Carbon::createFromDate($tahun, $bulan, 1);
        $namaBulanIndonesia = $this->getNamaBulan($bulan);
        $startOfMonth = $dateCarbon->copy()->startOfMonth()->toDateString();
        $endOfMonth = $dateCarbon->copy()->endOfMonth()->toDateString();

        $startOfYear = Carbon::createFromDate($tahun, 1, 1)->startOfYear()->toDateString();
        $endOfYear = Carbon::createFromDate($tahun, 12, 31)->endOfYear()->toDateString();

        // Ambil daftar seluruh Pimpinan/Atasan OTK yang memiliki bawahan
        $supervisorIdsInDb = User::whereNotNull('supervisor_id')->select('supervisor_id')->distinct();
        $supervisorsList = User::whereIn('users.id', $supervisorIdsInDb)
            ->leftJoin('otk_members', 'users.id', '=', 'otk_members.user_id')
            ->orderByRaw('COALESCE(otk_members.sort_order, 9999) ASC')
            ->select('users.id', 'users.name', 'users.jabatan', 'users.unit')
            ->get();

        // Ambil daftar unit kerja yang tersedia dalam OTK
        $unitsList = User::whereNotNull('unit')
            ->where('unit', '!=', '')
            ->distinct()
            ->orderBy('unit', 'asc')
            ->pluck('unit');

        // Cek apakah user adalah Pimpinan atau Kepala yang berhak memantau staf bawahan
        $isLeader = $this->isPimpinanAtauKepala($authUser);

        // Filter Scope MURNI BERDASARKAN STRUKTUR OTK
        $selectedSupervisorId = $request->input('supervisor_id');
        $selectedUnit = $request->input('unit');
        $selectedBidangOtk = $request->input('bidang_otk');
        $pimpinanTerpilih = null;

        if (!$isLeader) {
            // Selain akun pimpinan atau kepala: HANYA MENAMPILKAN DIRI SENDIRI
            $selectedSupervisorId = null;
            $selectedUnit = null;
            $selectedBidangOtk = null;
        } else {
            // Default untuk akun pimpinan/kepala:
            // Jika user memiliki bawahan dalam struktur OTK, otomatis tampilkan staf bawahannya sendiri
            $hasSubs = $authUser->subordinates()->exists();
            if (empty($selectedSupervisorId) && empty($selectedBidangOtk) && empty($selectedUnit) && !$request->has('all')) {
                if ($hasSubs) {
                    $selectedSupervisorId = $authUser->id;
                } elseif ($authUser->unit) {
                    $selectedUnit = $authUser->unit;
                }
            } elseif ($selectedSupervisorId === 'all') {
                $selectedSupervisorId = null;
            }
        }

        // Base Query User (HANYA PERSONEL YANG TERDAFTAR RESMI PADA OTK UIS)
        $userQuery = User::where('users.is_active', true)
            ->join('otk_members', 'users.id', '=', 'otk_members.user_id')
            ->leftJoin('users as sup', 'users.supervisor_id', '=', 'sup.id')
            ->select(
                'users.*',
                'otk_members.sort_order as otk_sort_order',
                'sup.name as supervisor_name',
                'sup.jabatan as supervisor_jabatan'
            );

        if (!$isLeader) {
            // Selain akun pimpinan atau kepala: Kunci ke akun diri sendiri
            $userQuery->where('users.id', $authUser->id);
        } else {
            // Filter Tim Berdasarkan Pimpinan / Atasan Terpilih
            if ($selectedSupervisorId) {
                $pimpinanTerpilih = User::find($selectedSupervisorId);
                if ($pimpinanTerpilih) {
                    // Ambil seluruh bawahan langsung dan berjenjang dari pimpinan ini
                    $subordinateIds = $pimpinanTerpilih->getAllSubordinateIds();

                    // Sesuai OTK: Dekan Fakultas (FEB, FST, FIKES) berkoordinasi di bawah Wakil Rektor I
                    $jabPimp = strtoupper(trim($pimpinanTerpilih->jabatan ?? ''));
                    $isWarek1 = str_contains($jabPimp, 'WAKIL REKTOR I')
                        && !str_contains($jabPimp, 'WAKIL REKTOR II')
                        && !str_contains($jabPimp, 'WAKIL REKTOR III');
                    if ($isWarek1) {
                        $dekans = User::where('is_active', true)
                            ->where('jabatan', 'LIKE', '%DEKAN%')
                            ->where('jabatan', 'NOT LIKE', '%WAKIL DEKAN%')
                            ->get();
                        foreach ($dekans as $dekan) {
                            $subordinateIds[] = $dekan->id;
                            $subordinateIds = array_merge($subordinateIds, $dekan->getAllSubordinateIds());
                        }
                        $subordinateIds = array_values(array_unique($subordinateIds));
                    }

                    $userQuery->whereIn('users.id', $subordinateIds);
                }
            } elseif (empty($selectedBidangOtk) && empty($selectedUnit) && empty($request->search)) {
                // Jika melihat seluruh OTK tanpa pimpinan tertentu, staf adalah seluruh anggota yang memiliki atasan
                $userQuery->whereNotNull('users.supervisor_id');
            }

            // Filter Unit
            if ($selectedUnit) {
                $userQuery->where('users.unit', $selectedUnit);
            }

            // Filter Grup / Bidang Koordinasi OTK
            if ($selectedBidangOtk) {
                $this->applyBidangOtkFilter($userQuery, $selectedBidangOtk);
            }
        }

        // Search Keyword
        if ($request->filled('search')) {
            $kw = trim($request->search);
            $userQuery->where(function ($q) use ($kw) {
                $q->where('users.name', 'like', "%{$kw}%")
                  ->orWhere('users.nidn', 'like', "%{$kw}%")
                  ->orWhere('users.jabatan', 'like', "%{$kw}%")
                  ->orWhere('users.unit', 'like', "%{$kw}%");
            });
        }

        // Urutkan STRICT SESUAI OTK
        $pegawaiList = $userQuery
            ->orderByRaw('COALESCE(otk_members.sort_order, 9999) ASC')
            ->orderBy('users.name', 'asc')
            ->get();

        $pegawaiIds = $pegawaiList->pluck('id')->toArray();

        // Ambil status Sakit / Izin bulan ini & hari ini secara batch (1 query, tanpa N+1)
        $todayStr = Carbon::today()->toDateString();
        $absensiBulanIzin = \App\Models\AbsensiKinerjaHarian::query()
            ->whereIn('user_id', $pegawaiIds)
            ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
            ->whereIn('status_datang', ['Sakit', 'Izin'])
            ->get(['user_id', 'tanggal', 'status_datang', 'catatan'])
            ->groupBy('user_id');

        $izinHariIniMap = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('pengajuan_izins')) {
            $todayApprovedIzins = \App\Models\PengajuanIzin::query()
                ->whereIn('user_id', $pegawaiIds)
                ->where('status', 'Disetujui')
                ->whereDate('tanggal_mulai', '<=', $todayStr)
                ->whereDate('tanggal_selesai', '>=', $todayStr)
                ->get(['user_id', 'jenis', 'keterangan']);
            foreach ($todayApprovedIzins as $iz) {
                $izinHariIniMap[$iz->user_id] = [
                    'jenis' => $iz->jenis,
                    'keterangan' => $iz->keterangan,
                ];
            }
        }

        // Ambil seluruh kegiatan dalam tahun berjalan untuk pegawai terpilih (berdasarkan penanggung jawab tugas)
        $kegiatanTahun = Kegiatan::query()
            ->whereIn('user_id', $pegawaiIds)
            ->where(function ($q) use ($startOfYear, $endOfYear) {
                $q->whereBetween('tanggal_mulai', [$startOfYear, $endOfYear])
                  ->orWhereBetween('created_at', [$startOfYear . ' 00:00:00', $endOfYear . ' 23:59:59'])
                  ->orWhereBetween('estimasi_tanggal_mulai', [$startOfYear, $endOfYear]);
            })
            ->get();

        // Rekap kinerja per pegawai
        $pegawaiData = [];
        $totalKegiatanBulanIniSemua = 0;
        $totalDetikBulanIniSemua = 0;
        $totalAktifBulanIni = 0;

        foreach ($pegawaiList as $pegawai) {
            $pid = $pegawai->id;

            // Filter kegiatan pegawai ini pada tahun berjalan (hanya tugas milik sendiri / penanggung jawab)
            // Catatan: Tag rekan kerja hanya bersifat sekadar mengetahui (CC), jam kerja & capaian kinerja
            // secara mutlak hanya dihitung untuk penanggung jawab/pembuat tugas.
            $userTasksAnnual = $kegiatanTahun->where('user_id', $pid);

            // Filter kegiatan pada bulan terpilih
            $userTasksMonth = $userTasksAnnual->filter(function ($item) use ($bulan, $tahun) {
                $tgl = $item->tanggal_mulai ?: ($item->estimasi_tanggal_mulai ?: ($item->created_at ? $item->created_at->format('Y-m-d') : null));
                if (!$tgl) return false;
                try {
                    $c = Carbon::parse($tgl);
                    return $c->month == $bulan && $c->year == $tahun;
                } catch (\Exception $e) {
                    return false;
                }
            });

            $jumKegiatanBulan = $userTasksMonth->count();

            // Hitung jam kerja resmi (Poin B: HANYA status Disetujui / Selesai) dan rincian status bulan ini
            $detikBulan = 0;
            $selesaiBulan = 0;
            $pendingBulan = 0;
            $prosesBulan = 0;
            $belumBulan = 0;

            foreach ($userTasksMonth as $task) {
                $isApprovedStatus = in_array($task->status, ['Disetujui', 'Selesai'], true);
                if ($isApprovedStatus) {
                    $detikBulan += KinerjaWaktuHelper::hitungDetikRealisasi($task);
                    $selesaiBulan++;
                } elseif (in_array($task->status, ['Menunggu Validasi', 'Perlu Revisi'], true)) {
                    $pendingBulan++;
                } elseif (in_array($task->status, ['Proses', 'Berjalan'], true)) {
                    $prosesBulan++;
                } else {
                    $belumBulan++;
                }
            }

            $jamKerjaBulan = round($detikBulan / 3600, 1);
            $jamKerjaBulanLabel = $this->formatJamMenit($detikBulan);

            // Akumulasi Tahunan
            $totalTahunan = $userTasksAnnual->count();
            $rutinTahunan = $userTasksAnnual->whereIn('kategori', ['Rencana Kerja', 'Rutinitas'])->count();
            $kepanitiaanTahunan = $userTasksAnnual->where('kategori', 'Kepanitiaan')->count();
            $insidentilTahunan = $userTasksAnnual->where('kategori', 'Insidentil')->count();
            $lainnyaTahunan = $totalTahunan - ($rutinTahunan + $kepanitiaanTahunan + $insidentilTahunan);
            if ($lainnyaTahunan > 0) {
                $rutinTahunan += $lainnyaTahunan;
            }

            if ($jumKegiatanBulan > 0) {
                $totalAktifBulanIni++;
            }
            $totalKegiatanBulanIniSemua += $jumKegiatanBulan;
            $totalDetikBulanIniSemua += $detikBulan;

            $persentaseSelesai = $jumKegiatanBulan > 0 ? round(($selesaiBulan / $jumKegiatanBulan) * 100) : 0;

            $userAbsIzinBulan = $absensiBulanIzin->get($pid, collect());
            $sakitBulan = $userAbsIzinBulan->where('status_datang', 'Sakit')->count();
            $izinBulan = $userAbsIzinBulan->where('status_datang', 'Izin')->count();

            $izinHariIni = $izinHariIniMap[$pid] ?? null;
            if (!$izinHariIni) {
                $absToday = $userAbsIzinBulan->first(fn ($a) => $a->tanggal && $a->tanggal->toDateString() === $todayStr);
                if ($absToday) {
                    $izinHariIni = [
                        'jenis' => $absToday->status_datang,
                        'keterangan' => $absToday->catatan ?: $absToday->status_datang,
                    ];
                }
            }

            $pegawaiData[] = [
                'pegawai' => $pegawai,
                'otk_no' => $pegawai->otk_sort_order !== null ? ($pegawai->otk_sort_order + 1) : '-',
                'avatar_initial' => $this->getInitials($pegawai->name),
                'avatar_color' => $this->getAvatarColor($pegawai->id),
                'jum_kegiatan_bulan' => $jumKegiatanBulan,
                'jam_kerja_bulan' => $jamKerjaBulan,
                'jam_kerja_bulan_label' => $jamKerjaBulanLabel,
                'detik_bulan' => $detikBulan,
                'selesai_bulan' => $selesaiBulan,
                'pending_bulan' => $pendingBulan,
                'proses_bulan' => $prosesBulan,
                'belum_bulan' => $belumBulan,
                'persentase_selesai' => $persentaseSelesai,
                'status_mencatat' => $jumKegiatanBulan > 0,
                'total_tahunan' => $totalTahunan,
                'rutin_tahunan' => $rutinTahunan,
                'kepanitiaan_tahunan' => $kepanitiaanTahunan,
                'insidentil_tahunan' => $insidentilTahunan,
                'sakit_bulan' => $sakitBulan,
                'izin_bulan' => $izinBulan,
                'izin_hari_ini' => $izinHariIni,
            ];
        }

        // Filter status_pencatatan jika dipilih
        if ($request->filled('status_pencatatan')) {
            $statusFilter = $request->status_pencatatan;
            if ($statusFilter === 'aktif') {
                $pegawaiData = array_values(array_filter($pegawaiData, fn($d) => $d['status_mencatat']));
            } elseif ($statusFilter === 'belum') {
                $pegawaiData = array_values(array_filter($pegawaiData, fn($d) => !$d['status_mencatat']));
            }
        }

        // Susun hierarki dropdown sub-staff sesuai struktur OTK (khusus pimpinan/rektor dengan multi-level bawahan & saat tidak sedang mencari)
        $useHierarchy = $isLeader && !$request->filled('search') && !$request->filled('status_pencatatan');
        [$pegawaiData, $hasHierarchy] = $this->buildHierarchicalRows($pegawaiData, $useHierarchy);

        // Summary KPI Stats
        $totalStaff = count($pegawaiList);
        $totalJamKerjaBulanIniSemua = round($totalDetikBulanIniSemua / 3600, 1);
        $avgJamKerja = $totalStaff > 0 ? round($totalJamKerjaBulanIniSemua / $totalStaff, 1) : 0;
        $avgDetik = $totalStaff > 0 ? (int) round($totalDetikBulanIniSemua / $totalStaff) : 0;
        $aktifPercentage = $totalStaff > 0 ? round(($totalAktifBulanIni / $totalStaff) * 100) : 0;

        $kpi = [
            'total_staff' => $totalStaff,
            'total_aktif' => $totalAktifBulanIni,
            'aktif_percentage' => $aktifPercentage,
            'total_kegiatan_bulan' => $totalKegiatanBulanIniSemua,
            'total_jam_kerja_bulan' => $totalJamKerjaBulanIniSemua,
            'total_jam_kerja_label' => $this->formatJamMenit($totalDetikBulanIniSemua),
            'avg_jam_kerja' => $avgJamKerja,
            'avg_jam_kerja_label' => $this->formatJamMenit($avgDetik),
        ];

        // Navigasi Prev & Next Month
        $prevDate = $dateCarbon->copy()->subMonth();
        $nextDate = $dateCarbon->copy()->addMonth();

        // Jika request via AJAX (saat user ganti bulan/tahun/filter tanpa refresh)
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            $cleanParams = $request->except(['bulan', 'tahun']);
            $cleanUrl = url('pemantauan-staff/' . $this->getSlugPeriode($bulan, $tahun)) . (!empty($cleanParams) ? '?' . http_build_query($cleanParams) : '');

            return response()->json([
                'success' => true,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'namaBulanIndonesia' => $namaBulanIndonesia,
                'kpi' => $kpi,
                'clean_url' => $cleanUrl,
                'prev_month' => $prevDate->month,
                'prev_year' => $prevDate->year,
                'next_month' => $nextDate->month,
                'next_year' => $nextDate->year,
                'export_excel_url' => route('pemantauan-staff.export-excel', array_merge($request->all(), ['bulan' => $bulan, 'tahun' => $tahun])),
                'export_pdf_url' => route('pemantauan-staff.export-pdf', array_merge($request->all(), ['bulan' => $bulan, 'tahun' => $tahun])),
                'html_kpi' => view('pages.pemantauan-staff.partials.kpi_cards', compact('kpi', 'namaBulanIndonesia', 'isLeader'))->render(),
                'html_table' => view('pages.pemantauan-staff.partials.table', compact('pegawaiData', 'bulan', 'tahun', 'namaBulanIndonesia', 'isLeader', 'hasHierarchy'))->render(),
            ]);
        }

        $standarJamList = StandarJamKerja::getCachedAll();

        return view('pages.pemantauan-staff.index', compact(
            'pegawaiData',
            'bulan',
            'tahun',
            'namaBulanIndonesia',
            'unitsList',
            'selectedUnit',
            'supervisorsList',
            'selectedSupervisorId',
            'pimpinanTerpilih',
            'selectedBidangOtk',
            'kpi',
            'prevDate',
            'nextDate',
            'isLeader',
            'hasHierarchy',
            'standarJamList'
        ));
    }

    /**
     * Menyusun daftar pegawai menjadi struktur pohon (tree) berjenjang sesuai supervisor_id OTK.
     *
     * @return array{0: array, 1: bool}
     */
    protected function buildHierarchicalRows(array $pegawaiData, bool $useHierarchy): array
    {
        if (!$useHierarchy || empty($pegawaiData)) {
            $flat = [];
            foreach ($pegawaiData as $idx => $row) {
                $row['tree_level'] = 0;
                $row['parent_id'] = null;
                $row['ancestor_ids'] = '';
                $row['has_children'] = false;
                $row['direct_children_count'] = 0;
                $row['descendant_count'] = 0;
                $row['tree_number'] = (string) ($idx + 1);
                $flat[] = $row;
            }
            return [$flat, false];
        }

        $byId = [];
        $wr1Id = null;
        $wr2Id = null;
        foreach ($pegawaiData as $row) {
            $u = $row['pegawai'];
            $byId[$u->id] = $row;
            $jabUpper = strtoupper(trim($u->jabatan ?? ''));
            if (str_contains($jabUpper, 'WAKIL REKTOR I')
                && !str_contains($jabUpper, 'WAKIL REKTOR II')
                && !str_contains($jabUpper, 'WAKIL REKTOR III')) {
                $wr1Id = $u->id;
            } elseif (str_contains($jabUpper, 'WAKIL REKTOR II')
                && !str_contains($jabUpper, 'WAKIL REKTOR III')) {
                $wr2Id = $u->id;
            }
        }

        $childrenMap = [];
        $rootIds = [];
        foreach ($pegawaiData as $row) {
            $u = $row['pegawai'];
            $id = $u->id;
            $supId = $u->supervisor_id;
            $jabUpper = strtoupper(trim($u->jabatan ?? ''));
            $nameUpper = strtoupper(trim($u->name ?? ''));

            // Sesuai OTK: di bawah Rektor hanya WR I, WR II, WR III; Dekan berada di bawah koordinasi Wakil Rektor I
            $isDekan = str_contains($jabUpper, 'DEKAN') && !str_contains($jabUpper, 'WAKIL DEKAN');
            if ($isDekan && $wr1Id && $wr1Id !== $id && (!$supId || !isset($byId[$supId]))) {
                $supId = $wr1Id;
            }

            // Sesuai OTK: Kepala LPTI (Dr. Muhammad Ropianto) berada di bawah koordinasi Wakil Rektor II
            $isKepalaLpti = str_contains($nameUpper, 'ROPIANTO')
                || str_contains($jabUpper, 'KEPALA LPTI')
                || str_contains($jabUpper, 'KA. LPTI')
                || str_contains($jabUpper, 'KA. UPT LPTI');
            if ($isKepalaLpti && $wr2Id && $wr2Id !== $id) {
                $supId = $wr2Id;
            }

            if ($supId && isset($byId[$supId]) && $supId !== $id) {
                $childrenMap[$supId][] = $id;
            } else {
                $rootIds[] = $id;
            }
        }

        // Hitung total keturunan (sub-staff) secara rekursif dengan proteksi siklus
        $descendantCounts = [];
        $countDescendants = function ($nodeId, array $visited = []) use (&$countDescendants, &$childrenMap, &$descendantCounts): int {
            if (isset($descendantCounts[$nodeId])) {
                return $descendantCounts[$nodeId];
            }
            if (in_array($nodeId, $visited, true)) {
                return 0;
            }
            $visited[] = $nodeId;
            $total = 0;
            foreach ($childrenMap[$nodeId] ?? [] as $childId) {
                if (!in_array($childId, $visited, true)) {
                    $total += 1 + $countDescendants($childId, $visited);
                }
            }
            return $descendantCounts[$nodeId] = $total;
        };

        foreach (array_keys($byId) as $uid) {
            $countDescendants($uid);
        }

        $ordered = [];
        $visitedGlobal = [];
        $hasHierarchy = false;

        $traverse = function ($nodeId, int $level, ?int $parentId, array $ancestors, string $numberPrefix) use (
            &$traverse,
            &$byId,
            &$childrenMap,
            &$descendantCounts,
            &$ordered,
            &$visitedGlobal,
            &$hasHierarchy
        ): void {
            if (isset($visitedGlobal[$nodeId]) || !isset($byId[$nodeId])) {
                return;
            }
            $visitedGlobal[$nodeId] = true;

            if ($level > 0) {
                $hasHierarchy = true;
            }

            $children = $childrenMap[$nodeId] ?? [];
            $row = $byId[$nodeId];
            $row['tree_level'] = $level;
            $row['parent_id'] = $parentId;
            $row['ancestor_ids'] = !empty($ancestors) ? (',' . implode(',', $ancestors) . ',') : '';
            $row['has_children'] = count($children) > 0;
            $row['direct_children_count'] = count($children);
            $row['descendant_count'] = $descendantCounts[$nodeId] ?? 0;
            $row['tree_number'] = $numberPrefix;

            $ordered[] = $row;

            $childAncestors = array_merge($ancestors, [$nodeId]);
            foreach ($children as $cIdx => $childId) {
                $childNumber = $numberPrefix . '.' . ($cIdx + 1);
                $traverse($childId, $level + 1, $nodeId, $childAncestors, $childNumber);
            }
        };

        foreach ($rootIds as $rIdx => $rootId) {
            $traverse($rootId, 0, null, [], (string) ($rIdx + 1));
        }

        // Pastikan tidak ada node yang tertinggal jika ada siklus di data
        $extraIdx = count($rootIds);
        foreach (array_keys($byId) as $uid) {
            if (!isset($visitedGlobal[$uid])) {
                $extraIdx++;
                $traverse($uid, 0, null, [], (string) $extraIdx);
            }
        }

        return [$ordered, $hasHierarchy];
    }

    /**
     * Helper filter berdasarkan Bidang Koordinasi OTK UIS.
     */
    protected function applyBidangOtkFilter($query, $bidang)
    {
        switch ($bidang) {
            case 'pimpinan_uis':
                $query->where(function ($q) {
                    $q->where('users.jabatan', 'LIKE', '%REKTOR%')
                      ->orWhere('users.unit', 'REKTORAT');
                });
                break;
            case 'warek1':
                // Wakil Rektor I & jajaran BAAK, Perpustakaan
                $warek = User::where('jabatan', 'LIKE', '%WAKIL REKTOR I%')->where('jabatan', 'NOT LIKE', '%II%')->where('jabatan', 'NOT LIKE', '%III%')->first();
                if ($warek) {
                    $query->whereIn('users.id', array_merge([$warek->id], $warek->getAllSubordinateIds()));
                } else {
                    $query->whereIn('users.unit', ['BAAK', 'PERPUSTAKAAN']);
                }
                break;
            case 'warek2':
                // Wakil Rektor II & jajaran BAUK, Keuangan, Sarpras, Kepegawaian (18 orang di screenshot)
                $warek = User::where('jabatan', 'LIKE', '%WAKIL REKTOR II%')->where('jabatan', 'NOT LIKE', '%III%')->first();
                if ($warek) {
                    $query->whereIn('users.id', array_merge([$warek->id], $warek->getAllSubordinateIds()));
                } else {
                    $query->whereIn('users.unit', ['BAUK']);
                }
                break;
            case 'warek3':
                // Wakil Rektor III & Kemahasiswaan
                $warek = User::where('jabatan', 'LIKE', '%WAKIL REKTOR III%')->first();
                if ($warek) {
                    $query->whereIn('users.id', array_merge([$warek->id], $warek->getAllSubordinateIds()));
                } else {
                    $query->whereIn('users.unit', ['BIRO KEMAHASISWAAN']);
                }
                break;
            case 'feb':
                $query->where('users.unit', 'LIKE', '%EKONOMI%');
                break;
            case 'fst':
                $query->where(function ($q) {
                    $q->where('users.unit', 'LIKE', '%SAINS%')
                      ->orWhere('users.unit', 'LIKE', '%TEKNIK%');
                });
                break;
            case 'fikes':
                $query->where('users.unit', 'LIKE', '%KESEHATAN%');
                break;
            case 'lembaga':
                $query->where(function ($q) {
                    $q->where('users.unit', 'LIKE', '%LPPM%')
                      ->orWhere('users.unit', 'LIKE', '%LPMI%')
                      ->orWhere('users.unit', 'LIKE', '%LPTI%')
                      ->orWhere('users.unit', 'LIKE', '%ICT%')
                      ->orWhere('users.unit', 'LIKE', '%PERPUSTAKAAN%');
                });
                break;
        }
    }

    /**
     * Endpoint AJAX untuk memuat modal rincian kegiatan staf yang dipantau.
     */
    public function detail(Request $request, $id)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('login');
        }

        // Resolve user jika $id adalah slug nama
        if (!is_numeric($id)) {
            $matched = User::where('is_active', true)->get()->first(function ($u) use ($id) {
                return \Illuminate\Support\Str::slug($u->name) === $id;
            });
            if ($matched) {
                $id = $matched->id;
            }
        }

        // Jika bukan pimpinan atau kepala, hanya boleh mengakses detail kinerjanya sendiri
        if (!$this->isPimpinanAtauKepala($authUser) && (int)$id !== (int)$authUser->id) {
            $id = $authUser->id;
        }

        $pegawai = User::where('users.id', $id)
            ->leftJoin('users as sup', 'users.supervisor_id', '=', 'sup.id')
            ->leftJoin('otk_members', 'users.id', '=', 'otk_members.user_id')
            ->select('users.*', 'sup.name as sup_name', 'sup.jabatan as sup_jabatan', 'otk_members.sort_order')
            ->firstOrFail();

        $periode = $request->input('periode'); // 'all' atau null
        $bulanParam = $request->input('bulan');
        $tahun = (int) $request->input('tahun', now()->year);

        $isAllPeriod = ($periode === 'all' || $bulanParam === 'all');
        $bulan = $isAllPeriod ? 'all' : (int) ($bulanParam ?: now()->month);

        $kegiatanQuery = Kegiatan::query()
            ->where(function ($q) use ($id) {
                $q->where('user_id', $id)
                  ->orWhereHas('taggedUsers', fn($qu) => $qu->where('users.id', $id));
            });

        if (!$isAllPeriod && is_numeric($bulan)) {
            $bulanInt = (int) $bulan;
            $kegiatanQuery->where(function ($q) use ($bulanInt, $tahun) {
                $q->where(function ($sub) use ($bulanInt, $tahun) {
                    $sub->whereMonth('tanggal_mulai', $bulanInt)->whereYear('tanggal_mulai', $tahun);
                })->orWhere(function ($sub) use ($bulanInt, $tahun) {
                    $sub->whereNull('tanggal_mulai')
                        ->whereMonth('created_at', $bulanInt)
                        ->whereYear('created_at', $tahun);
                })->orWhere(function ($sub) use ($bulanInt, $tahun) {
                    $sub->whereNull('tanggal_mulai')
                        ->whereMonth('estimasi_tanggal_mulai', $bulanInt)
                        ->whereYear('estimasi_tanggal_mulai', $tahun);
                });
            });
        }

        $kegiatanList = $kegiatanQuery
            ->with(['user:id,name', 'milestones', 'taggedUsers:id,name'])
            ->orderByRaw('COALESCE(tanggal_mulai, estimasi_tanggal_mulai, DATE(created_at)) DESC')
            ->orderBy('id', 'desc')
            ->get();

        $tasksData = $kegiatanList->map(function ($t) use ($id, $authUser) {
            $isOwner = ((int)$t->user_id === (int)$id);
            $durasiDetik = $isOwner ? KinerjaWaktuHelper::hitungDetikRealisasi($t) : 0;
            $canValidate = $isOwner && $authUser->canValidateTask($t);

            // Grouping date key (Y-m-d)
            $dateRaw = $t->tanggal_mulai ?: ($t->estimasi_tanggal_mulai ?: $t->created_at->format('Y-m-d'));
            $dateCarbon = Carbon::parse($dateRaw);
            $dateGroupKey = $dateCarbon->format('Y-m-d');
            $dateGroupLabel = $dateCarbon->translatedFormat('l, d F Y');

            // Format Jam & Menit Realisasi
            $durasiJamMenit = '-';
            if ($durasiDetik > 0) {
                $h = floor($durasiDetik / 3600);
                $m = floor(($durasiDetik % 3600) / 60);
                if ($h > 0 && $m > 0) {
                    $durasiJamMenit = "{$h} jam {$m} menit";
                } elseif ($h > 0) {
                    $durasiJamMenit = "{$h} jam";
                } elseif ($m > 0) {
                    $durasiJamMenit = "{$m} menit";
                } else {
                    $durasiJamMenit = "< 1 menit";
                }
            }

            // Jam Realisasi & Estimasi Text
            $hasRealMulai = !empty($t->waktu_mulai) && $t->waktu_mulai !== '00:00:00';
            $hasRealSelesai = !empty($t->waktu_selesai) && $t->waktu_selesai !== '00:00:00';
            $hasEstMulai = !empty($t->estimasi_jam_mulai) && $t->estimasi_jam_mulai !== '00:00:00';
            $hasEstSelesai = !empty($t->estimasi_jam_selesai) && $t->estimasi_jam_selesai !== '00:00:00';

            $estText = '';
            if ($hasEstMulai || $hasEstSelesai) {
                $estStart = $hasEstMulai ? substr($t->estimasi_jam_mulai, 0, 5) : '';
                $estEnd = $hasEstSelesai ? substr($t->estimasi_jam_selesai, 0, 5) : '';
                $estText = ($estStart && $estEnd) ? ($estStart . ' - ' . $estEnd) : ($estStart ?: 's.d ' . $estEnd);
            }

            $realText = '';
            if ($hasRealMulai && $hasRealSelesai) {
                $realText = substr($t->waktu_mulai, 0, 5) . ' - ' . substr($t->waktu_selesai, 0, 5);
            } elseif ($hasRealMulai) {
                $realText = substr($t->waktu_mulai, 0, 5);
            }

            return [
                'model' => $t,
                'id' => $t->id,
                'uraian_tugas' => $t->uraian_tugas,
                'kategori' => $t->kategori ?: 'Kegiatan Utama',
                'status' => $t->status ?: 'Belum Mulai',
                'tanggal_mulai' => $t->tanggal_mulai,
                'waktu_mulai' => $t->waktu_mulai,
                'tanggal_selesai' => $t->tanggal_selesai,
                'waktu_selesai' => $t->waktu_selesai,
                'estimasi_tanggal_mulai' => $t->estimasi_tanggal_mulai,
                'estimasi_jam_mulai' => $t->estimasi_jam_mulai,
                'estimasi_tanggal_selesai' => $t->estimasi_tanggal_selesai,
                'estimasi_jam_selesai' => $t->estimasi_jam_selesai,
                'has_real_mulai' => $hasRealMulai,
                'has_real_selesai' => $hasRealSelesai,
                'real_text' => $realText,
                'est_text' => $estText,
                'durasi_detik' => $durasiDetik,
                'durasi_menit' => (int) round($durasiDetik / 60),
                'is_durasi_manual' => (bool) ($t->is_durasi_manual ?? false),
                'durasi_jam_menit' => $durasiJamMenit,
                'durasi_jam_dec' => round($durasiDetik / 3600, 1),
                'is_owner' => $isOwner,
                'pemilik_nama' => $t->user?->name ?? 'Pegawai',
                'hasil_kerja' => $this->cleanHtml($t->hasil_kerja) ?: null,
                'rencana_tindak_lanjut' => $this->cleanHtml($t->rencana_tindak_lanjut) ?: null,
                'file_url' => $t->file ? asset('storage/' . $t->file) : null,
                'file_name' => $t->file ? basename($t->file) : null,
                'url_external' => $t->url_external,
                'can_validate' => $canValidate,
                'validated_at' => $t->validated_at ? Carbon::parse($t->validated_at)->translatedFormat('d M Y H:i') : null,
                'catatan_validasi' => $t->catatan_validasi,
                'date_group_key' => $dateGroupKey,
                'date_group_label' => $dateGroupLabel,
            ];
        });

        $ownedTasks = $tasksData->where('is_owner', true);
        // Poin B: Total Jam Kerja Resmi hanya menghitung kegiatan yang berstatus Disetujui / Selesai
        $totalDetik = $ownedTasks->whereIn('status', ['Disetujui', 'Selesai'])->sum('durasi_detik');
        $totH = floor($totalDetik / 3600);
        $totM = floor(($totalDetik % 3600) / 60);
        $totalJamFormatted = $totH > 0 
            ? ($totM > 0 ? "{$totH} jam {$totM} menit" : "{$totH} jam") 
            : ($totM > 0 ? "{$totM} menit" : "0 jam");

        $pendingDetik = $ownedTasks->whereIn('status', ['Menunggu Validasi', 'Perlu Revisi'])->sum('durasi_detik');
        $pH = floor($pendingDetik / 3600);
        $pM = floor(($pendingDetik % 3600) / 60);
        $pendingJamFormatted = $pH > 0
            ? ($pM > 0 ? "{$pH}j {$pM}m" : "{$pH} jam")
            : ($pM > 0 ? "{$pM} menit" : "0 jam");

        $totalTasks = $ownedTasks->count();
        $disetujuiCount = $ownedTasks->whereIn('status', ['Disetujui', 'Selesai'])->count();
        $menungguCount = $ownedTasks->where('status', 'Menunggu Validasi')->count();
        $revisiCount = $ownedTasks->where('status', 'Perlu Revisi')->count();
        $prosesCount = $ownedTasks->whereIn('status', ['Proses', 'Berjalan'])->count();
        $taggedCount = $tasksData->where('is_owner', false)->count();

        // Team info for top indicator
        $subordinateIds = method_exists($authUser, 'getAllSubordinateIds') ? $authUser->getAllSubordinateIds() : [];
        $totalTeam = count($subordinateIds);
        if ($totalTeam === 0 && $this->isPimpinanAtauKepala($authUser)) {
            $totalTeam = User::where('is_active', true)->whereNotNull('supervisor_id')->count();
            $totalPendingTeam = Kegiatan::where('status', 'Menunggu Validasi')->count();
        } else {
            $totalPendingTeam = Kegiatan::whereIn('user_id', $subordinateIds)->where('status', 'Menunggu Validasi')->count();
        }

        // Group tasks by date
        $groupedTasks = $tasksData->groupBy('date_group_key')->sortKeysDesc();

        if ($request->ajax() && $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'pegawai' => [
                    'id' => $pegawai->id,
                    'name' => $pegawai->name,
                    'jabatan' => $pegawai->jabatan ?: 'Staf',
                    'unit' => $pegawai->unit ?: 'Universitas Ibnu Sina',
                    'atasan' => $pegawai->sup_name ? ($pegawai->sup_name . ' (' . ($pegawai->sup_jabatan ?: 'Atasan') . ')') : 'Pimpinan Utama',
                    'nomor_wa' => $pegawai->nomor_wa,
                    'otk_no' => $pegawai->sort_order !== null ? ($pegawai->sort_order + 1) : '-',
                    'avatar_initial' => $this->getInitials($pegawai->name),
                    'avatar_color' => $this->getAvatarColor($pegawai->id),
                ],
                'tasks' => $tasksData->values(),
                'total_tasks' => $totalTasks,
                'total_jam' => round($totalDetik / 3600, 1),
                'total_jam_formatted' => $totalJamFormatted,
                'selesai_count' => $disetujuiCount,
                'disetujui_count' => $disetujuiCount,
                'revisi_count' => $revisiCount,
                'proses_count' => $prosesCount,
                'tagged_count' => $taggedCount,
            ]);
        }

        $daftarBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return view('pages.pemantauan-staff.detail', compact(
            'pegawai',
            'tasksData',
            'groupedTasks',
            'bulan',
            'tahun',
            'isAllPeriod',
            'daftarBulan',
            'totalTasks',
            'totalJamFormatted',
            'pendingJamFormatted',
            'pendingDetik',
            'disetujuiCount',
            'menungguCount',
            'revisiCount',
            'prosesCount',
            'taggedCount',
            'totalTeam',
            'totalPendingTeam',
            'authUser'
        ));
    }

    /**
     * Endpoint untuk validasi satu tugas dari pemantauan staf.
     */
    public function validateTask(Request $request, $kegiatan)
    {
        return $this->executeValidateTask($request, $kegiatan);
    }

    /**
     * Endpoint untuk batch validasi tugas dari pemantauan staf.
     */
    public function batchValidate(Request $request)
    {
        return $this->executeBatchValidate($request);
    }

    /**
     * Simpan / perbarui Standar Jam Kerja (ABK) oleh Kabid / Pimpinan Unit / Admin.
     */
    public function saveStandarJam(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser || !$this->isPimpinanAtauKepala($authUser)) {
            return response()->json(['success' => false, 'message' => 'Hanya Pimpinan/Kabid atau Admin yang dapat mengatur Standar Jam Kerja.'], 403);
        }

        if (!StandarJamKerja::tableReady()) {
            return response()->json(['success' => false, 'message' => 'Tabel standar_jam_kerjas belum tersedia. Jalankan php artisan migrate.'], 500);
        }

        $validated = $request->validate([
            'standards' => 'required|array|min:1',
            'standards.*.id' => 'required|integer|exists:standar_jam_kerjas,id',
            'standards.*.durasi_menit' => 'required|integer|min:5|max:720',
            'standards.*.nama_tugas' => 'nullable|string|max:120',
            'standards.*.kata_kunci' => 'nullable|string|max:255',
            'new_nama_tugas' => 'nullable|string|max:120',
            'new_kata_kunci' => 'nullable|string|max:255',
            'new_durasi_menit' => 'nullable|integer|min:5|max:720',
            'apply_existing' => 'nullable|boolean',
        ]);

        foreach ($validated['standards'] as $row) {
            $std = StandarJamKerja::find($row['id']);
            if ($std) {
                $update = [
                    'durasi_menit' => (int) $row['durasi_menit'],
                    'updated_by' => $authUser->id,
                ];
                if (!empty($row['nama_tugas'])) {
                    $update['nama_tugas'] = trim($row['nama_tugas']);
                }
                if (array_key_exists('kata_kunci', $row) && $std->kode !== 'lainnya') {
                    $update['kata_kunci'] = trim((string) $row['kata_kunci']);
                }
                $std->update($update);
            }
        }

        // Tambah jenis standar baru jika diisi
        if (!empty($validated['new_nama_tugas']) && !empty($validated['new_durasi_menit'])) {
            $kode = \Illuminate\Support\Str::slug($validated['new_nama_tugas'], '_');
            StandarJamKerja::updateOrCreate(
                ['source_app' => 'sihumas', 'kode' => substr($kode, 0, 55)],
                [
                    'nama_tugas' => trim($validated['new_nama_tugas']),
                    'kata_kunci' => trim((string) ($validated['new_kata_kunci'] ?: $validated['new_nama_tugas'])),
                    'durasi_menit' => (int) $validated['new_durasi_menit'],
                    'keterangan' => 'Standar khusus ditambahkan oleh ' . $authUser->name,
                    'prioritas' => 25,
                    'is_active' => true,
                    'updated_by' => $authUser->id,
                ]
            );
        }

        StandarJamKerja::clearCache();

        // Opsional: terapkan ulang ke seluruh kegiatan integrasi eksternal yang belum dikoreksi manual
        $recalculated = 0;
        if (!empty($validated['apply_existing'])) {
            $hasManualCol = Schema::hasColumn('kegiatans', 'is_durasi_manual');
            $query = Kegiatan::where(function ($q) {
                $q->where('source_type', 'like', 'sihumas:%')
                  ->orWhere('source_type', 'like', 'mybaak:%')
                  ->orWhere('source_type', 'like', 'external_%')
                  ->orWhere('source_type', 'sihumas')
                  ->orWhere('source_type', 'mybaak');
            });
            if ($hasManualCol) {
                $query->where(function ($q) {
                    $q->whereNull('is_durasi_manual')->orWhere('is_durasi_manual', false);
                });
            }

            $query->chunkById(200, function ($items) use (&$recalculated) {
                foreach ($items as $item) {
                    $sourceApp = 'sihumas';
                    $src = (string) $item->source_type;
                    if (preg_match('/^([a-z0-9_-]+):/i', $src, $m)) {
                        $sourceApp = strtolower($m[1]);
                    } elseif (preg_match('/^external_([a-z0-9_-]+)_/i', $src, $m)) {
                        $sourceApp = strtolower($m[1]);
                    }
                    $minutes = StandarJamKerja::resolveMinutesForTask((string) $item->uraian_tugas, $sourceApp);
                    $tgl = $item->tanggal_mulai ?: ($item->created_at ? $item->created_at->format('Y-m-d') : now()->format('Y-m-d'));
                    $mulai = (!empty($item->waktu_mulai) && $item->waktu_mulai !== '00:00:00') ? $item->waktu_mulai : '14:00:00';
                    $selesai = Carbon::parse($tgl . ' ' . $mulai)->addMinutes($minutes)->format('H:i:s');

                    $item->update([
                        'durasi_detik' => $minutes * 60,
                        'waktu_selesai' => $selesai,
                    ]);
                    $recalculated++;
                }
            });
        }

        $msg = 'Standar Jam Kerja (ABK) berhasil disimpan.';
        if ($recalculated > 0) {
            $msg .= " {$recalculated} kegiatan integrasi ikut diperbarui durasinya.";
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'recalculated' => $recalculated,
        ]);
    }

    /**
     * Koreksi / penetapan durasi jam kerja satu kegiatan langsung oleh Kabid / Atasan (dan opsional langsung Setujui).
     */
    public function updateTaskDuration(Request $request, $kegiatanId)
    {
        $authUser = Auth::user();
        $kegiatan = Kegiatan::findOrFail($kegiatanId);

        if (!$authUser || (!$authUser->canValidateTask($kegiatan) && !$this->isPimpinanAtauKepala($authUser))) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki wewenang mengubah durasi kegiatan ini.'], 403);
        }

        $validated = $request->validate([
            'durasi_menit' => 'required|integer|min:5|max:1440',
            'approve_now' => 'nullable|boolean',
            'catatan_validasi' => 'nullable|string|max:500',
        ]);

        $menit = (int) $validated['durasi_menit'];
        $detik = $menit * 60;
        $tgl = $kegiatan->tanggal_mulai ?: ($kegiatan->created_at ? $kegiatan->created_at->format('Y-m-d') : now()->format('Y-m-d'));
        $mulai = (!empty($kegiatan->waktu_mulai) && $kegiatan->waktu_mulai !== '00:00:00') ? $kegiatan->waktu_mulai : '14:00:00';
        $selesai = Carbon::parse($tgl . ' ' . $mulai)->addMinutes($menit)->format('H:i:s');

        $updateData = [
            'durasi_detik' => $detik,
            'waktu_mulai' => $mulai,
            'waktu_selesai' => $selesai,
        ];

        if (Schema::hasColumn('kegiatans', 'is_durasi_manual')) {
            $updateData['is_durasi_manual'] = true;
        }

        $approveNow = !empty($validated['approve_now']);
        if ($approveNow) {
            $updateData['status'] = 'Disetujui';
            $updateData['validated_by'] = $authUser->id;
            $updateData['validated_at'] = now();
            if (!empty($validated['catatan_validasi'])) {
                $updateData['catatan_validasi'] = trim($validated['catatan_validasi']);
            }
        }

        $kegiatan->update($updateData);

        $h = floor($detik / 3600);
        $m = floor(($detik % 3600) / 60);
        $formatted = $h > 0
            ? ($m > 0 ? "{$h} jam {$m} menit" : "{$h} jam")
            : "{$m} menit";

        return response()->json([
            'success' => true,
            'message' => $approveNow
                ? "Durasi ditetapkan ({$formatted}) dan kegiatan resmi disetujui."
                : "Durasi kerja berhasil diperbarui menjadi {$formatted}.",
            'data' => [
                'id' => $kegiatan->id,
                'durasi_detik' => $detik,
                'durasi_menit' => $menit,
                'durasi_formatted' => $formatted,
                'durasi_jam_dec' => round($detik / 3600, 1),
                'status' => $kegiatan->status,
            ],
        ]);
    }

    /**
     * Export data pemantauan staf ke format Excel.
     */
    public function exportExcel(Request $request)
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);
        $namaBulan = $this->getNamaBulan($bulan);

        $authUser = Auth::user();
        $isLeader = $this->isPimpinanAtauKepala($authUser);

        $selectedSupervisorId = $request->input('supervisor_id');
        $selectedUnit = $request->input('unit');
        $selectedBidangOtk = $request->input('bidang_otk');

        if (!$isLeader) {
            $selectedSupervisorId = null;
            $selectedUnit = null;
            $selectedBidangOtk = null;
        } else {
            if (empty($selectedSupervisorId) && empty($selectedBidangOtk) && empty($selectedUnit) && !$request->has('all')) {
                if ($authUser->subordinates()->exists()) {
                    $selectedSupervisorId = $authUser->id;
                }
            } elseif ($selectedSupervisorId === 'all') {
                $selectedSupervisorId = null;
            }
        }

        $userQuery = User::where('users.is_active', true)
            ->join('otk_members', 'users.id', '=', 'otk_members.user_id')
            ->leftJoin('users as sup', 'users.supervisor_id', '=', 'sup.id')
            ->select('users.*', 'otk_members.sort_order as otk_sort_order', 'sup.name as supervisor_name');

        if (!$isLeader) {
            $userQuery->where('users.id', $authUser->id);
        } else {
            if ($selectedSupervisorId) {
                $pimpinan = User::find($selectedSupervisorId);
                if ($pimpinan) {
                    $userQuery->whereIn('users.id', $pimpinan->getAllSubordinateIds());
                }
            } elseif (empty($selectedBidangOtk) && empty($selectedUnit) && empty($request->search)) {
                $userQuery->whereNotNull('users.supervisor_id');
            }

            if ($selectedUnit) {
                $userQuery->where('users.unit', $selectedUnit);
            }

            if ($selectedBidangOtk) {
                $this->applyBidangOtkFilter($userQuery, $selectedBidangOtk);
            }
        }

        if ($request->filled('search')) {
            $kw = trim($request->search);
            $userQuery->where(function ($q) use ($kw) {
                $q->where('users.name', 'like', "%{$kw}%")
                  ->orWhere('users.nidn', 'like', "%{$kw}%")
                  ->orWhere('users.jabatan', 'like', "%{$kw}%");
            });
        }

        $pegawaiList = $userQuery
            ->orderByRaw('COALESCE(otk_members.sort_order, 9999) ASC')
            ->orderBy('users.name', 'asc')
            ->get();
        $pegawaiIds = $pegawaiList->pluck('id')->toArray();

        $startOfYear = Carbon::createFromDate($tahun, 1, 1)->startOfYear()->toDateString();
        $endOfYear = Carbon::createFromDate($tahun, 12, 31)->endOfYear()->toDateString();

        $kegiatanTahun = Kegiatan::query()
            ->whereIn('user_id', $pegawaiIds)
            ->where(function ($q) use ($startOfYear, $endOfYear) {
                $q->whereBetween('tanggal_mulai', [$startOfYear, $endOfYear])
                  ->orWhereBetween('created_at', [$startOfYear . ' 00:00:00', $endOfYear . ' 23:59:59'])
                  ->orWhereBetween('estimasi_tanggal_mulai', [$startOfYear, $endOfYear]);
            })
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Pemantauan Staff OTK');

        // Header Dokumen
        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', 'UNIVERSITAS IBNU SINA - REKAPITULASI PEMANTAUAN STAFF SESUAI STRUKTUR OTK');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF15432D'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', 'Periode Pemantauan: ' . $namaBulan . ' ' . $tahun . ($selectedUnit ? ' | Unit: ' . $selectedUnit : ''));
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header Kolom
        $sheet->mergeCells('A4:A5');
        $sheet->setCellValue('A4', 'No OTK');

        $sheet->mergeCells('B4:B5');
        $sheet->setCellValue('B4', 'Nama Pegawai & Jabatan OTK');

        $sheet->mergeCells('C4:C5');
        $sheet->setCellValue('C4', 'Unit Kerja');

        $sheet->mergeCells('D4:D5');
        $sheet->setCellValue('D4', 'Atasan Langsung OTK');

        $sheet->mergeCells('E4:F4');
        $sheet->setCellValue('E4', 'Bulan ' . $namaBulan . ' ' . $tahun);
        $sheet->setCellValue('E5', 'Jum. Kegiatan');
        $sheet->setCellValue('F5', 'Jum. Jam Kerja');

        $sheet->mergeCells('G4:J4');
        $sheet->setCellValue('G4', 'Tahun Kinerja Berjalan (' . $tahun . ')');
        $sheet->setCellValue('G5', 'Total');
        $sheet->setCellValue('H5', 'Utama / Rutin');
        $sheet->setCellValue('I5', 'Kepanitiaan');
        $sheet->setCellValue('J5', 'Insidental');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '15432D'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
            ],
        ];
        $sheet->getStyle('A4:J5')->applyFromArray($headerStyle);

        $row = 6;
        $no = 1;
        foreach ($pegawaiList as $pegawai) {
            $pid = $pegawai->id;

            // Filter kegiatan pegawai ini pada tahun berjalan (hanya tugas milik sendiri / penanggung jawab)
            $userTasksAnnual = $kegiatanTahun->where('user_id', $pid);

            $userTasksMonth = $userTasksAnnual->filter(function ($item) use ($bulan, $tahun) {
                $tgl = $item->tanggal_mulai ?: ($item->estimasi_tanggal_mulai ?: ($item->created_at ? $item->created_at->format('Y-m-d') : null));
                if (!$tgl) return false;
                try {
                    $c = Carbon::parse($tgl);
                    return $c->month == $bulan && $c->year == $tahun;
                } catch (\Exception $e) {
                    return false;
                }
            });

            $detikBulan = 0;
            foreach ($userTasksMonth as $task) {
                if (in_array($task->status, ['Disetujui', 'Selesai'], true)) {
                    $detikBulan += KinerjaWaktuHelper::hitungDetikRealisasi($task);
                }
            }
            $jamKerjaBulan = round($detikBulan / 3600, 1);
            $jamKerjaBulanLabel = $this->formatJamMenit($detikBulan);

            $totalTahunan = $userTasksAnnual->count();
            $rutinTahunan = $userTasksAnnual->whereIn('kategori', ['Rencana Kerja', 'Rutinitas'])->count();
            $kepanitiaanTahunan = $userTasksAnnual->where('kategori', 'Kepanitiaan')->count();
            $insidentilTahunan = $userTasksAnnual->where('kategori', 'Insidentil')->count();

            $noOtk = $pegawai->otk_sort_order !== null ? ($pegawai->otk_sort_order + 1) : $no;

            $sheet->setCellValue('A' . $row, $no);
            $sheet->setCellValue('B' . $row, $pegawai->name . "\n" . ($pegawai->jabatan ?: 'Staf'));
            $sheet->getStyle('B' . $row)->getAlignment()->setWrapText(true);
            $sheet->setCellValue('C' . $row, $pegawai->unit ?: 'Universitas');
            $sheet->setCellValue('D' . $row, $pegawai->supervisor_name ?: '-');
            $sheet->setCellValue('E' . $row, $userTasksMonth->count());
            $sheet->setCellValue('F' . $row, $this->formatJamMenit($detikBulan));
            $sheet->setCellValue('G' . $row, $totalTahunan);
            $sheet->setCellValue('H' . $row, $rutinTahunan);
            $sheet->setCellValue('I' . $row, $kepanitiaanTahunan);
            $sheet->setCellValue('J' . $row, $insidentilTahunan);

            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $row . ':J' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            if ($no % 2 == 0) {
                $sheet->getStyle('A' . $row . ':J' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $sheet->getStyle('A' . $row . ':J' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');

            $row++;
            $no++;
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Pemantauan_Staff_OTK_' . str_replace(' ', '_', $namaBulan) . '_' . $tahun . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    /**
     * Export data pemantauan staf ke format PDF.
     */
    public function exportPdf(Request $request)
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);
        $namaBulanIndonesia = $this->getNamaBulan($bulan);

        $authUser = Auth::user();
        $isLeader = $this->isPimpinanAtauKepala($authUser);

        $selectedSupervisorId = $request->input('supervisor_id');
        $selectedUnit = $request->input('unit');
        $selectedBidangOtk = $request->input('bidang_otk');

        if (!$isLeader) {
            $selectedSupervisorId = null;
            $selectedUnit = null;
            $selectedBidangOtk = null;
        } else {
            if (empty($selectedSupervisorId) && empty($selectedBidangOtk) && empty($selectedUnit) && !$request->has('all')) {
                if ($authUser->subordinates()->exists()) {
                    $selectedSupervisorId = $authUser->id;
                }
            } elseif ($selectedSupervisorId === 'all') {
                $selectedSupervisorId = null;
            }
        }

        $userQuery = User::where('users.is_active', true)
            ->join('otk_members', 'users.id', '=', 'otk_members.user_id')
            ->leftJoin('users as sup', 'users.supervisor_id', '=', 'sup.id')
            ->select('users.*', 'otk_members.sort_order as otk_sort_order', 'sup.name as supervisor_name');

        if (!$isLeader) {
            $userQuery->where('users.id', $authUser->id);
        } else {
            if ($selectedSupervisorId) {
                $pimpinan = User::find($selectedSupervisorId);
                if ($pimpinan) {
                    $userQuery->whereIn('users.id', $pimpinan->getAllSubordinateIds());
                }
            } elseif (empty($selectedBidangOtk) && empty($selectedUnit) && empty($request->search)) {
                $userQuery->whereNotNull('users.supervisor_id');
            }

            if ($selectedUnit) {
                $userQuery->where('users.unit', $selectedUnit);
            }

            if ($selectedBidangOtk) {
                $this->applyBidangOtkFilter($userQuery, $selectedBidangOtk);
            }
        }

        if ($request->filled('search')) {
            $kw = trim($request->search);
            $userQuery->where(function ($q) use ($kw) {
                $q->where('users.name', 'like', "%{$kw}%")
                  ->orWhere('users.nidn', 'like', "%{$kw}%")
                  ->orWhere('users.jabatan', 'like', "%{$kw}%");
            });
        }

        $pegawaiList = $userQuery
            ->orderByRaw('COALESCE(otk_members.sort_order, 9999) ASC')
            ->orderBy('users.name', 'asc')
            ->get();
        $pegawaiIds = $pegawaiList->pluck('id')->toArray();

        $startOfYear = Carbon::createFromDate($tahun, 1, 1)->startOfYear()->toDateString();
        $endOfYear = Carbon::createFromDate($tahun, 12, 31)->endOfYear()->toDateString();

        $kegiatanTahun = Kegiatan::query()
            ->whereIn('user_id', $pegawaiIds)
            ->where(function ($q) use ($startOfYear, $endOfYear) {
                $q->whereBetween('tanggal_mulai', [$startOfYear, $endOfYear])
                  ->orWhereBetween('created_at', [$startOfYear . ' 00:00:00', $endOfYear . ' 23:59:59'])
                  ->orWhereBetween('estimasi_tanggal_mulai', [$startOfYear, $endOfYear]);
            })
            ->get();

        $pegawaiData = [];
        foreach ($pegawaiList as $pegawai) {
            $pid = $pegawai->id;

            // Filter kegiatan pegawai ini pada tahun berjalan (hanya tugas milik sendiri / penanggung jawab)
            $userTasksAnnual = $kegiatanTahun->where('user_id', $pid);

            $userTasksMonth = $userTasksAnnual->filter(function ($item) use ($bulan, $tahun) {
                $tgl = $item->tanggal_mulai ?: ($item->estimasi_tanggal_mulai ?: ($item->created_at ? $item->created_at->format('Y-m-d') : null));
                if (!$tgl) return false;
                try {
                    $c = Carbon::parse($tgl);
                    return $c->month == $bulan && $c->year == $tahun;
                } catch (\Exception $e) {
                    return false;
                }
            });

            $detikBulan = 0;
            foreach ($userTasksMonth as $task) {
                if (in_array($task->status, ['Disetujui', 'Selesai'], true)) {
                    $detikBulan += KinerjaWaktuHelper::hitungDetikRealisasi($task);
                }
            }
            $jamKerjaBulan = round($detikBulan / 3600, 1);
            $jamKerjaBulanLabel = $this->formatJamMenit($detikBulan);

            $totalTahunan = $userTasksAnnual->count();
            $rutinTahunan = $userTasksAnnual->whereIn('kategori', ['Rencana Kerja', 'Rutinitas'])->count();
            $kepanitiaanTahunan = $userTasksAnnual->where('kategori', 'Kepanitiaan')->count();
            $insidentilTahunan = $userTasksAnnual->where('kategori', 'Insidentil')->count();

            $pegawaiData[] = [
                'pegawai' => $pegawai,
                'otk_no' => $pegawai->otk_sort_order !== null ? ($pegawai->otk_sort_order + 1) : '-',
                'jum_kegiatan_bulan' => $userTasksMonth->count(),
                'jam_kerja_bulan' => $jamKerjaBulan,
                'jam_kerja_bulan_label' => $this->formatJamMenit($detikBulan),
                'total_tahunan' => $totalTahunan,
                'rutin_tahunan' => $rutinTahunan,
                'kepanitiaan_tahunan' => $kepanitiaanTahunan,
                'insidentil_tahunan' => $insidentilTahunan,
            ];
        }

        $pdf = Pdf::loadView('pages.pemantauan-staff.pdf', compact(
            'pegawaiData',
            'bulan',
            'tahun',
            'namaBulanIndonesia',
            'selectedUnit'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('Pemantauan_Staff_OTK_' . str_replace(' ', '_', $namaBulanIndonesia) . '_' . $tahun . '.pdf');
    }

    /**
     * Format durasi detik ke satuan jam dan menit yang mudah dibaca pimpinan (mis. "30 jam 30 menit", "45 menit", "0 jam").
     */
    protected function formatJamMenit(int $detik): string
    {
        if ($detik <= 0) {
            return '0 jam';
        }

        $totalMenit = (int) round($detik / 60);
        if ($totalMenit <= 0) {
            return '< 1 menit';
        }

        $jam = intdiv($totalMenit, 60);
        $menit = $totalMenit % 60;

        if ($jam > 0 && $menit > 0) {
            return "{$jam} jam {$menit} menit";
        }
        if ($jam > 0) {
            return "{$jam} jam";
        }

        return "{$menit} menit";
    }

    /**
     * Helper nama inisial untuk avatar pegawai.
     */
    protected function getInitials($name): string
    {
        $words = preg_split('/\s+/', trim($name));
        $initials = '';
        foreach ($words as $w) {
            $w = trim($w, ".,_ \t\n\r\0\x0B");
            if (!empty($w)) {
                $initials .= strtoupper($w[0]);
                if (strlen($initials) >= 2) break;
            }
        }
        return $initials ?: 'ST';
    }

    /**
     * Helper palet warna elegan untuk avatar.
     */
    protected function getAvatarColor($id): string
    {
        $colors = [
            '#15432D', '#1D4ED8', '#B45309', '#047857',
            '#4338CA', '#BE185D', '#0E7490', '#475569',
            '#6D28D9', '#0F766E', '#C2410C', '#334155'
        ];
        return $colors[$id % count($colors)];
    }

    /**
     * Helper nama bulan bahasa Indonesia.
     */
    protected function getNamaBulan(int $bulan): string
    {
        $daftarBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return $daftarBulan[$bulan] ?? 'Bulan ' . $bulan;
    }

    /**
     * Cek apakah akun merupakan Pimpinan atau Kepala yang berhak memantau staf bawahan.
     * Akun selain pimpinan atau kepala hanya boleh melihat kinerjanya sendiri.
     */
    protected function isPimpinanAtauKepala($user): bool
    {
        if (!$user) {
            return false;
        }

        // Super Admin sistem selalu memiliki hak pemantauan pimpinan
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Memiliki staf bawahan langsung/berjenjang dalam struktur hierarki OTK
        if ($user->subordinates()->exists()) {
            return true;
        }

        // Periksa kata kunci pimpinan atau kepala pada jabatan resmi OTK
        $jabatan = strtoupper(trim($user->jabatan ?? ''));
        $pimpinanKeywords = [
            'REKTOR', 'WAKIL REKTOR', 'DEKAN', 'WAKIL DEKAN',
            'KEPALA', 'KA. ', 'KA.', 'KAPRODI', 'KETUA PROGRAM STUDI',
            'KETUA JURUSAN', 'KABID', 'DIREKTUR', 'PIMPINAN'
        ];

        foreach ($pimpinanKeywords as $kw) {
            if (str_contains($jabatan, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Helper generate slug periode (tanpa simpan di database).
     */
    protected function getSlugPeriode(int $bulan, int $tahun): string
    {
        $daftarBulan = [
            1 => 'januari', 2 => 'februari', 3 => 'maret', 4 => 'april',
            5 => 'mei', 6 => 'juni', 7 => 'juli', 8 => 'agustus',
            9 => 'september', 10 => 'oktober', 11 => 'november', 12 => 'desember'
        ];
        $b = $daftarBulan[$bulan] ?? $bulan;
        return $b . '-' . $tahun;
    }

    /**
     * Parse slug periode seperti 'februari-2026' menjadi array ['bulan' => 2, 'tahun' => 2026] tanpa database.
     */
    protected function parseSlugPeriode(?string $slug): ?array
    {
        if (empty($slug)) {
            return null;
        }

        $daftarBulan = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
            'january' => 1, 'february' => 2, 'march' => 3, 'may' => 5,
            'june' => 6, 'july' => 7, 'august' => 8, 'october' => 10, 'december' => 12
        ];

        if (preg_match('/^([a-zA-Z]+)-(\d{4})$/', $slug, $matches)) {
            $namaBulan = strtolower($matches[1]);
            $tahun = (int) $matches[2];
            if (isset($daftarBulan[$namaBulan])) {
                return ['bulan' => $daftarBulan[$namaBulan], 'tahun' => $tahun];
            }
        } elseif (preg_match('/^(\d{1,2})-(\d{4})$/', $slug, $matches)) {
            $bulan = (int) $matches[1];
            $tahun = (int) $matches[2];
            if ($bulan >= 1 && $bulan <= 12) {
                return ['bulan' => $bulan, 'tahun' => $tahun];
            }
        }

        return null;
    }

    /**
     * Bersihkan teks dari tag HTML dan entitas HTML
     */
    protected function cleanHtml(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        // Decode entitas HTML awal
        $decoded = html_entity_decode((string)$html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Ganti penutup tag blok dan <br> menjadi spasi agar kata antar paragraf tidak menyatu
        $withSpaces = preg_replace('/<\/(p|div|li|h[1-6])>/i', ' ', $decoded);
        $withSpaces = preg_replace('/<(br|hr)\s*\/?>/i', ' ', $withSpaces);

        // Hapus semua tag HTML
        $clean = strip_tags($withSpaces);

        // Bersihkan non-breaking space dan entitas sisa
        $clean = str_replace(["\xc2\xa0", '&nbsp;', '&ndash;', '&mdash;', '&hellip;'], [' ', ' ', '–', '—', '...'], $clean);
        $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Rapikan spasi berlebih
        $clean = preg_replace('/\s+/', ' ', $clean);

        return trim($clean);
    }
}
