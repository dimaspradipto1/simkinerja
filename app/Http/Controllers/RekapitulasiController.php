<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\RencanaKerja;
use App\Models\PeriodeAkademik;
use App\Models\RekapStatusSetting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class RekapitulasiController extends Controller
{
    /**
     * Display the Rekapitulasi Beban Kerja (ABK) page per Staff & Analisis Formasi Unit.
     */
    public function index(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $abk = $this->buildAbkAnalysis($request, $authUser);

        return view('pages.rekapitulasi.index', $abk);
    }

    /**
     * Hitung Analisis Beban Kerja (ABK) per Staff & Analisis Formasi Unit.
     * Standar UIS: 5 hari kerja (Senin-Jumat) x 6 jam/hari = 30 jam/minggu.
     * Hanya menghitung kegiatan berstatus Disetujui / Selesai, tanpa inflasi SK multi-bulan.
     */
    private function buildAbkAnalysis(Request $request, User $authUser): array
    {
        $jamPerHari = 6; // Jam kerja normal UIS: 14:00 - 20:00 (6 jam/hari)
        $periodeMode = $request->input('periode_mode', 'bulanan');
        if (!in_array($periodeMode, ['mingguan', 'bulanan', 'semester'], true)) {
            $periodeMode = 'bulanan';
        }

        $periodeAkademiks = PeriodeAkademik::getAllOrdered();
        $defaultPeriode = PeriodeAkademik::getActive();
        $selectedPeriodeId = $request->input('periode_akademik_id', $defaultPeriode?->id);

        $bulan = (int) $request->input('bulan', now()->month);
        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }
        $tahun = (int) $request->input('tahun', now()->year);
        if ($tahun < 2020 || $tahun > 2035) {
            $tahun = now()->year;
        }

        $daftarBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        // Tentukan rentang tanggal & jumlah hari kerja (Senin-Jumat)
        if ($periodeMode === 'mingguan') {
            $weekAnchor = $request->filled('week_start')
                ? Carbon::parse($request->input('week_start'))->startOfWeek(Carbon::MONDAY)
                : now()->startOfWeek(Carbon::MONDAY);
            $startDate = $weekAnchor->copy();
            $endDate = $weekAnchor->copy()->endOfWeek(Carbon::SUNDAY);
            $workingDays = 5; // 5 hari kerja (Senin - Jumat)
            $periodeLabel = $startDate->translatedFormat('d M Y') . ' – ' . $endDate->translatedFormat('d M Y') . ' (Mingguan)';
            $prevWeekStart = $startDate->copy()->subWeek()->toDateString();
            $nextWeekStart = $startDate->copy()->addWeek()->toDateString();
        } elseif ($periodeMode === 'bulanan') {
            $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
            $endDate = $startDate->copy()->endOfMonth();
            $workingDays = $this->countWorkingDays($startDate, $endDate);
            $periodeLabel = ($daftarBulan[$bulan] ?? 'Bulan ' . $bulan) . ' ' . $tahun . " ({$workingDays} hari kerja)";
            $prevWeekStart = null;
            $nextWeekStart = null;
        } else {
            $selectedPeriodeObj = $periodeAkademiks->firstWhere('id', $selectedPeriodeId) ?: $defaultPeriode;
            $selectedPeriodeId = $selectedPeriodeObj?->id;
            $startDate = now()->startOfYear();
            $endDate = now()->endOfYear();
            // Standar 1 Semester Akademik efektif: 20 minggu x 5 hari kerja = 100 hari kerja (600 jam)
            $workingDays = 100;
            $periodeLabel = ($selectedPeriodeObj?->nama_periode ?? 'Periode Akademik') . " (Standar 20 minggu / {$workingDays} hari kerja)";
            $prevWeekStart = null;
            $nextWeekStart = null;
        }

        $targetJam = $workingDays * $jamPerHari;
        $targetDetik = $targetJam * 3600;

        // Ambil daftar staf sesuai lingkup otoritas & urutan resmi Struktur OTK
        $subordinateIds = $this->resolveSubordinateIds($authUser);
        $hasOtkTable = Schema::hasTable('otk_members');

        $staffQuery = User::query()
            ->where('users.is_active', true)
            ->whereIn('users.id', $subordinateIds);

        if ($hasOtkTable) {
            $staffQuery->leftJoin('otk_members', 'users.id', '=', 'otk_members.user_id')
                ->select('users.*', 'otk_members.sort_order as otk_sort_order')
                ->orderByRaw('CASE WHEN otk_members.sort_order IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('otk_members.sort_order', 'asc')
                ->orderBy('users.name', 'asc');
        } else {
            $staffQuery->orderBy('users.unit', 'asc')->orderBy('users.name', 'asc');
        }

        $allScopedStaff = $staffQuery->get();

        // Daftar unit untuk filter dropdown
        $availableUnits = $allScopedStaff
            ->map(fn ($u) => trim((string) ($u->unit ?? '')))
            ->filter(fn ($u) => $u !== '')
            ->unique()
            ->values();

        $selectedUnit = trim((string) $request->input('unit', ''));
        $searchKeyword = trim((string) $request->input('search', ''));
        $selectedStatusBeban = trim((string) $request->input('status_beban', 'all'));

        $filteredStaff = $allScopedStaff->filter(function ($u) use ($selectedUnit, $searchKeyword) {
            if ($selectedUnit !== '' && trim((string) ($u->unit ?? '')) !== $selectedUnit) {
                return false;
            }
            if ($searchKeyword !== '') {
                $hay = mb_strtolower(($u->name ?? '') . ' ' . ($u->jabatan ?? '') . ' ' . ($u->unit ?? '') . ' ' . ($u->nidn ?? ''));
                return str_contains($hay, mb_strtolower($searchKeyword));
            }
            return true;
        })->values();

        $staffIds = $filteredStaff->pluck('id')->all();

        // Ambil kegiatan dalam periode terpilih (kecualikan induk proyek yang memiliki sub-kegiatan agar tidak double-count)
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        $tasksInPeriod = collect();
        if (!empty($staffIds)) {
            $taskQuery = Kegiatan::query()
                ->with('milestones')
                ->whereIn('user_id', $staffIds)
                ->whereDoesntHave('subKegiatans');

            if ($periodeMode === 'semester' && $selectedPeriodeId) {
                $taskQuery->where('periode_akademik_id', $selectedPeriodeId);
            } else {
                $taskQuery->where(function ($q) use ($startStr, $endStr) {
                    $q->whereBetween('tanggal_mulai', [$startStr, $endStr])
                      ->orWhere(function ($sub) use ($startStr, $endStr) {
                          $sub->whereNull('tanggal_mulai')
                              ->whereBetween('estimasi_tanggal_mulai', [$startStr, $endStr]);
                      })
                      ->orWhere(function ($sub) use ($startStr, $endStr) {
                          $sub->whereNull('tanggal_mulai')
                              ->whereNull('estimasi_tanggal_mulai')
                              ->whereBetween('created_at', [$startStr . ' 00:00:00', $endStr . ' 23:59:59']);
                      });
                });
            }

            $tasksInPeriod = $taskQuery
                ->orderByRaw('COALESCE(tanggal_mulai, estimasi_tanggal_mulai, DATE(created_at)) DESC')
                ->orderBy('id', 'desc')
                ->get()
                ->groupBy('user_id');
        }

        // Hitung ABK per staf
        $staffRows = collect();
        foreach ($filteredStaff as $staff) {
            $userTasks = $tasksInPeriod->get($staff->id, collect());

            $rutinitasDetik = 0;
            $kepanitiaanDetik = 0;
            $insidentilDetik = 0;
            $approvedCount = 0;
            $pendingCount = 0;
            $detailTasks = [];

            foreach ($userTasks as $task) {
                $status = (string) ($task->status ?? '');
                $isApproved = in_array($status, ['Disetujui', 'Selesai'], true);

                if (!$isApproved) {
                    if (in_array($status, ['Menunggu Validasi', 'Perlu Revisi'], true)) {
                        $pendingCount++;
                    }
                    continue;
                }

                $approvedCount++;
                $sec = $this->calculateSafeActualSeconds($task);
                $katLower = mb_strtolower(trim((string) ($task->kategori ?? 'Rutinitas')));

                if (str_contains($katLower, 'panitia')) {
                    $kepanitiaanDetik += $sec;
                    $katGroup = 'Kepanitiaan';
                } elseif (str_contains($katLower, 'insident')) {
                    $insidentilDetik += $sec;
                    $katGroup = 'Insidentil';
                } else {
                    $rutinitasDetik += $sec;
                    $katGroup = 'Rutinitas';
                }

                $tglRaw = $task->tanggal_mulai ?: ($task->estimasi_tanggal_mulai ?: ($task->created_at ? $task->created_at->format('Y-m-d') : null));
                $tglIso = $tglRaw ? Carbon::parse($tglRaw)->format('Y-m-d') : '0000-00-00';
                $detailTasks[] = [
                    'id' => $task->id,
                    'tanggal_iso' => $tglIso,
                    'tanggal' => $tglRaw ? Carbon::parse($tglRaw)->translatedFormat('d M Y') : '-',
                    'uraian' => trim(strip_tags((string) $task->uraian_tugas)),
                    'kategori' => $katGroup,
                    'durasi_label' => $this->formatJamMenitAbk($sec),
                    'durasi_detik' => $sec,
                ];
            }

            $totalDetik = $rutinitasDetik + $kepanitiaanDetik + $insidentilDetik;
            $rasioTotal = $targetDetik > 0 ? round(($totalDetik / $targetDetik) * 100, 1) : 0;
            $rasioRutinitas = $targetDetik > 0 ? round(($rutinitasDetik / $targetDetik) * 100, 1) : 0;
            $rasioKepanitiaan = $targetDetik > 0 ? round(($kepanitiaanDetik / $targetDetik) * 100, 1) : 0;
            $rasioInsidentil = $targetDetik > 0 ? round(($insidentilDetik / $targetDetik) * 100, 1) : 0;

            $diagnosis = $this->diagnoseStaffWorkload($rasioTotal, $rasioRutinitas);

            $staffRows->push([
                'user' => $staff,
                'unit_label' => trim((string) ($staff->unit ?? '')) ?: 'Unit Lainnya',
                'rutinitas_detik' => $rutinitasDetik,
                'kepanitiaan_detik' => $kepanitiaanDetik,
                'insidentil_detik' => $insidentilDetik,
                'total_detik' => $totalDetik,
                'rutinitas_label' => $this->formatJamMenitAbk($rutinitasDetik),
                'kepanitiaan_label' => $this->formatJamMenitAbk($kepanitiaanDetik),
                'insidentil_label' => $this->formatJamMenitAbk($insidentilDetik),
                'total_label' => $this->formatJamMenitAbk($totalDetik),
                'target_detik' => $targetDetik,
                'target_label' => $targetJam . ' jam',
                'approved_count' => $approvedCount,
                'pending_count' => $pendingCount,
                'rasio_total' => $rasioTotal,
                'rasio_rutinitas' => $rasioRutinitas,
                'rasio_kepanitiaan' => $rasioKepanitiaan,
                'rasio_insidentil' => $rasioInsidentil,
                'status_code' => $diagnosis['code'],
                'status_label' => $diagnosis['label'],
                'rekomendasi' => $diagnosis['rekomendasi'],
                'badge_class' => $diagnosis['badge_class'],
                'detail_tasks' => $detailTasks,
            ]);
        }

        // Hitung Analisis Formasi Kebutuhan Staf per Unit (sebelum filter status_beban agar data unit utuh)
        $unitAnalysis = $staffRows->groupBy('unit_label')->map(function ($rows, $unitName) use ($targetDetik, $targetJam) {
            $jumlahStaf = $rows->count();
            $kapasitasDetik = $jumlahStaf * $targetDetik;
            $rutinitasUnitDetik = $rows->sum('rutinitas_detik');
            $totalUnitDetik = $rows->sum('total_detik');

            $kebutuhanIdeal = $targetDetik > 0 ? round($rutinitasUnitDetik / $targetDetik, 1) : 0;
            $selisihStaf = round($kebutuhanIdeal - $jumlahStaf, 1);
            $rasioRutinitasUnit = $kapasitasDetik > 0 ? round(($rutinitasUnitDetik / $kapasitasDetik) * 100, 1) : 0;
            $rasioTotalUnit = $kapasitasDetik > 0 ? round(($totalUnitDetik / $kapasitasDetik) * 100, 1) : 0;

            $overloadStrukturalCount = $rows->whereIn('status_code', ['overload_kritis', 'overload_ringan'])->count();
            $underloadCount = $rows->where('status_code', 'underload')->count();

            if ($selisihStaf >= 0.8) {
                $tambahan = (int) ceil($selisihStaf);
                $kesimpulan = "Perlu Tambahan +{$tambahan} Staf";
                $catatan = 'Beban rutinitas unit melebihi kapasitas seluruh staf.';
                $level = 'danger';
            } elseif ($overloadStrukturalCount > 0 && $underloadCount > 0) {
                $kesimpulan = 'Redistribusi Beban Internal';
                $catatan = "Terdapat {$overloadStrukturalCount} staf overload dan {$underloadCount} staf yang masih longgar, lakukan pemerataan beban terlebih dahulu sebelum rekrutmen.";
                $level = 'warning';
            } elseif ($rasioTotalUnit > 100 && $rasioRutinitasUnit <= 85) {
                $kesimpulan = 'Lonjakan Kepanitiaan / Musiman';
                $catatan = 'Kelebihan beban berasal dari kepanitiaan atau insidentil sehingga belum perlu merekrut staf tetap.';
                $level = 'info';
            } elseif ($rasioTotalUnit >= 70) {
                $kesimpulan = 'Formasi Cukup & Ideal';
                $catatan = 'Kapasitas unit seimbang dengan beban kerja saat ini.';
                $level = 'success';
            } else {
                $kesimpulan = 'Kapasitas Unit Masih Longgar';
                $catatan = 'Belum memerlukan tambahan staf; optimalkan pencatatan atau penugasan.';
                $level = 'secondary';
            }

            return [
                'unit' => $unitName,
                'jumlah_staf' => $jumlahStaf,
                'kapasitas_label' => ($jumlahStaf * $targetJam) . ' jam',
                'rutinitas_label' => $this->formatJamMenitAbk($rutinitasUnitDetik),
                'total_label' => $this->formatJamMenitAbk($totalUnitDetik),
                'rasio_rutinitas' => $rasioRutinitasUnit,
                'rasio_total' => $rasioTotalUnit,
                'kebutuhan_ideal' => $kebutuhanIdeal,
                'kesimpulan' => $kesimpulan,
                'catatan' => $catatan,
                'level' => $level,
            ];
        })->values();

        // Filter status beban jika dipilih
        $displayRows = $selectedStatusBeban !== '' && $selectedStatusBeban !== 'all'
            ? $staffRows->where('status_code', $selectedStatusBeban)->values()
            : $staffRows->values();

        // Ringkasan KPI Eksekutif
        $summary = [
            'total_staff' => $staffRows->count(),
            'ideal_count' => $staffRows->where('status_code', 'ideal')->count(),
            'overload_struktural_count' => $staffRows->whereIn('status_code', ['overload_kritis', 'overload_ringan'])->count(),
            'overload_temporer_count' => $staffRows->where('status_code', 'overload_temporer')->count(),
            'underload_count' => $staffRows->where('status_code', 'underload')->count(),
            'total_rutinitas_label' => $this->formatJamMenitAbk($staffRows->sum('rutinitas_detik')),
            'total_kepanitiaan_label' => $this->formatJamMenitAbk($staffRows->sum('kepanitiaan_detik')),
            'total_insidentil_label' => $this->formatJamMenitAbk($staffRows->sum('insidentil_detik')),
            'total_all_label' => $this->formatJamMenitAbk($staffRows->sum('total_detik')),
        ];

        $isLeaderRekap = $authUser->isAdmin()
            || $authUser->isSuperAdmin()
            || $authUser->isPimpinanRektorat()
            || $authUser->isPimpinanUnit()
            || $allScopedStaff->count() > 1;

        return [
            'isLeaderRekap' => $isLeaderRekap,
            'statusSettings' => RekapStatusSetting::getCachedMap(),
            'periodeMode' => $periodeMode,
            'periodeLabel' => $periodeLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'weekStart' => $startDate->toDateString(),
            'prevWeekStart' => $prevWeekStart,
            'nextWeekStart' => $nextWeekStart,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'daftarBulan' => $daftarBulan,
            'periodeAkademiks' => $periodeAkademiks,
            'selectedPeriodeId' => $selectedPeriodeId,
            'workingDays' => $workingDays,
            'jamPerHari' => $jamPerHari,
            'targetJam' => $targetJam,
            'availableUnits' => $availableUnits,
            'selectedUnit' => $selectedUnit,
            'searchKeyword' => $searchKeyword,
            'selectedStatusBeban' => $selectedStatusBeban,
            'staffRows' => $displayRows,
            'unitAnalysis' => $unitAnalysis,
            'summary' => $summary,
        ];
    }

    /**
     * Hitung jumlah hari kerja (Senin - Jumat) dalam rentang tanggal.
     */
    private function countWorkingDays(Carbon $start, Carbon $end): int
    {
        if ($end->lt($start)) {
            return 0;
        }
        $days = 0;
        $cursor = $start->copy()->startOfDay();
        $limit = $end->copy()->startOfDay();
        while ($cursor->lte($limit)) {
            if ($cursor->isWeekday()) {
                $days++;
            }
            $cursor->addDay();
        }
        return $days;
    }

    /**
     * Hitung durasi aktual kegiatan secara aman (anti-inflasi SK kepanitiaan 3-5 bulan).
     */
    private function calculateSafeActualSeconds(Kegiatan $task): int
    {
        // 1. Prioritas utama: durasi_detik yang sudah tercatat (timer, ABK, atau ditetapkan Kabid)
        if (!empty($task->durasi_detik) && (int) $task->durasi_detik > 0) {
            return (int) $task->durasi_detik;
        }

        // 2. Selisih jam mulai & selesai di hari yang sama (tanpa mengalikan jumlah hari SK!)
        if (!empty($task->waktu_mulai) && !empty($task->waktu_selesai)
            && $task->waktu_mulai !== '00:00:00' && $task->waktu_selesai !== '00:00:00') {
            $t1 = strtotime('2000-01-01 ' . $task->waktu_mulai);
            $t2 = strtotime('2000-01-01 ' . $task->waktu_selesai);
            if ($t1 && $t2 && $t2 > $t1) {
                return (int) ($t2 - $t1);
            }
        }

        // 3. Fallback: akumulasi durasi milestone jika ada
        if ($task->relationLoaded('milestones') && $task->milestones->isNotEmpty()) {
            $sum = (int) $task->milestones->sum(fn ($m) => (int) ($m->total_durasi_detik ?? ($m->durasi_detik ?? 0)));
            if ($sum > 0) {
                return $sum;
            }
        }

        return 0;
    }

    /**
     * Matriks diagnosis beban kerja (dinamis dari RekapStatusSetting).
     */
    private function diagnoseStaffWorkload(float $rasioTotal, float $rasioRutinitas): array
    {
        return RekapStatusSetting::diagnose($rasioTotal, $rasioRutinitas);
    }

    /**
     * Simpan pengaturan custom Status, Rekomendasi & Batas Persentase oleh Admin / Pimpinan.
     */
    public function saveStatusSettings(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser || (!$authUser->isAdmin() && !$authUser->isSuperAdmin() && !$authUser->isPimpinanRektorat() && !$authUser->isPimpinanUnit())) {
            return response()->json(['success' => false, 'message' => 'Hanya Pimpinan atau Admin yang dapat mengubah pengaturan status ini.'], 403);
        }

        if (!RekapStatusSetting::tableReady()) {
            return response()->json(['success' => false, 'message' => 'Tabel rekap_status_settings belum tersedia. Jalankan php artisan migrate.'], 500);
        }

        if ($request->boolean('reset_defaults')) {
            foreach (RekapStatusSetting::defaultRows() as $row) {
                RekapStatusSetting::updateOrCreate(
                    ['code' => $row['code']],
                    array_merge($row, ['updated_by' => $authUser->id])
                );
            }
            RekapStatusSetting::clearCache();

            return response()->json([
                'success' => true,
                'message' => 'Pengaturan Status & Rekomendasi berhasil dikembalikan ke bawaan.',
            ]);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.code' => 'required|string|in:overload_kritis,overload_ringan,overload_temporer,ideal,underload',
            'items.*.label' => 'required|string|max:100',
            'items.*.rekomendasi' => 'required|string|max:255',
            'items.*.min_rasio_total' => 'required|numeric|min:0|max:500',
            'items.*.min_rasio_rutinitas' => 'nullable|numeric|min:0|max:500',
        ]);

        RekapStatusSetting::ensureDefaultsExist();

        foreach ($validated['items'] as $item) {
            RekapStatusSetting::where('code', $item['code'])->update([
                'label' => trim($item['label']),
                'rekomendasi' => trim($item['rekomendasi']),
                'min_rasio_total' => (float) $item['min_rasio_total'],
                'min_rasio_rutinitas' => (float) ($item['min_rasio_rutinitas'] ?? 0),
                'updated_by' => $authUser->id,
            ]);
        }

        RekapStatusSetting::clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan Status & Rekomendasi berhasil disimpan.',
        ]);
    }

    /**
     * Format detik ke satuan jam dan menit (contoh: "28 jam 30 mnt", "30 jam", "0 jam").
     */
    private function formatJamMenitAbk(int $detik): string
    {
        if ($detik <= 0) {
            return '0 jam';
        }
        $totalMenit = (int) round($detik / 60);
        if ($totalMenit <= 0) {
            return '< 1 mnt';
        }
        $jam = intdiv($totalMenit, 60);
        $menit = $totalMenit % 60;
        if ($jam > 0 && $menit > 0) {
            return "{$jam} jam {$menit} mnt";
        }
        return $jam > 0 ? "{$jam} jam" : "{$menit} mnt";
    }

    /**
     * Export Excel Analisis Beban Kerja (ABK) — 2 Sheet: Per Staff & Formasi per Unit.
     */
    public function exportAbkExcel(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $abk = $this->buildAbkAnalysis($request, $authUser);
        $spreadsheet = new Spreadsheet();

        // SHEET 1: REKAPITULASI BEBAN KERJA STAFF (ABK)
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('Beban Kerja Staff');

        $s1->mergeCells('A1:K1');
        $s1->setCellValue('A1', 'UNIVERSITAS IBNU SINA - REKAPITULASI BEBAN KERJA STAFF');
        $s1->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('046B26');
        $s1->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $s1->mergeCells('A2:K2');
        $s1->setCellValue('A2', 'Periode: ' . $abk['periodeLabel'] . ' | Standar UIS: ' . $abk['workingDays'] . ' hari kerja × ' . $abk['jamPerHari'] . ' jam = ' . $abk['targetJam'] . ' jam');
        $s1->getStyle('A2')->getFont()->setItalic(true)->setSize(10);
        $s1->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headers1 = [
            'A4' => 'No',
            'B4' => 'Nama Staff & Jabatan OTK',
            'C4' => 'Unit OTK',
            'D4' => 'Rutinitas',
            'E4' => 'Kepanitiaan',
            'F4' => 'Insidentil',
            'G4' => 'Total Jam Kerja',
            'H4' => 'Target Jam',
            'I4' => 'Rasio (%)',
            'J4' => 'Status Beban Kerja',
            'K4' => 'Rekomendasi Keputusan',
        ];
        foreach ($headers1 as $cell => $label) {
            $s1->setCellValue($cell, $label);
        }
        $s1->getStyle('A4:K4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '046B26']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $s1->getRowDimension(4)->setRowHeight(24);

        $r = 5;
        foreach ($abk['staffRows'] as $idx => $row) {
            $u = $row['user'];
            $s1->setCellValue('A' . $r, $idx + 1);
            $s1->setCellValue('B' . $r, $u->name . "\n" . ($u->jabatan ?: 'Staf'));
            $s1->getStyle('B' . $r)->getAlignment()->setWrapText(true);
            $s1->setCellValue('C' . $r, $row['unit_label']);
            $s1->setCellValue('D' . $r, $row['rutinitas_label']);
            $s1->setCellValue('E' . $r, $row['kepanitiaan_label']);
            $s1->setCellValue('F' . $r, $row['insidentil_label']);
            $s1->setCellValue('G' . $r, $row['total_label']);
            $s1->setCellValue('H' . $r, $row['target_label']);
            $s1->setCellValue('I' . $r, $row['rasio_total'] . '%');
            $s1->setCellValue('J' . $r, $row['status_label']);
            $s1->setCellValue('K' . $r, $row['rekomendasi']);

            $s1->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $s1->getStyle("D{$r}:I{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $s1->getStyle("A{$r}:K{$r}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
            if ($idx % 2 === 1) {
                $s1->getStyle("A{$r}:K{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }
            $r++;
        }
        foreach (range('A', 'K') as $col) {
            $s1->getColumnDimension($col)->setAutoSize(true);
        }

        // SHEET 2: ANALISIS FORMASI KEBUTUHAN STAF PER UNIT (Khusus Pimpinan / Admin)
        if (!empty($abk['isLeaderRekap'])) {
            $s2 = $spreadsheet->createSheet();
            $s2->setTitle('Analisis Formasi Unit');

            $s2->mergeCells('A1:I1');
            $s2->setCellValue('A1', 'ANALISIS FORMASI & KEBUTUHAN TAMBAHAN STAF PER UNIT OTK');
            $s2->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('046B26');
            $s2->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $headers2 = [
                'A3' => 'No',
                'B3' => 'Unit OTK',
                'C3' => 'Jumlah Staf',
                'D3' => 'Kapasitas Unit',
                'E3' => 'Realisasi Rutinitas',
                'F3' => 'Total Realisasi',
                'G3' => 'Kebutuhan Ideal (Org)',
                'H3' => 'Kesimpulan Formasi',
                'I3' => 'Catatan Rekomendasi',
            ];
            foreach ($headers2 as $cell => $label) {
                $s2->setCellValue($cell, $label);
            }
            $s2->getStyle('A3:I3')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '046B26']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
            $s2->getRowDimension(3)->setRowHeight(24);

            $r2 = 4;
            foreach ($abk['unitAnalysis'] as $idx => $uRow) {
                $s2->setCellValue('A' . $r2, $idx + 1);
                $s2->setCellValue('B' . $r2, $uRow['unit']);
                $s2->setCellValue('C' . $r2, $uRow['jumlah_staf']);
                $s2->setCellValue('D' . $r2, $uRow['kapasitas_label']);
                $s2->setCellValue('E' . $r2, $uRow['rutinitas_label'] . ' (' . $uRow['rasio_rutinitas'] . '%)');
                $s2->setCellValue('F' . $r2, $uRow['total_label'] . ' (' . $uRow['rasio_total'] . '%)');
                $s2->setCellValue('G' . $r2, $uRow['kebutuhan_ideal']);
                $s2->setCellValue('H' . $r2, $uRow['kesimpulan']);
                $s2->setCellValue('I' . $r2, $uRow['catatan']);

                $s2->getStyle("A{$r2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $s2->getStyle("C{$r2}:G{$r2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $s2->getStyle("A{$r2}:I{$r2}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
                $r2++;
            }
            foreach (range('A', 'I') as $col) {
                $s2->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        if ($abk['periodeMode'] === 'bulanan') {
            $periodeSlug = ($abk['daftarBulan'][$abk['bulan']] ?? $abk['bulan']) . '_' . $abk['tahun'];
        } elseif ($abk['periodeMode'] === 'mingguan') {
            $periodeSlug = 'Minggu_' . $abk['startDate']->format('d_M_Y');
        } else {
            $periodeSlug = preg_replace('/[^A-Za-z0-9]+/', '_', trim((string) ($abk['periodeAkademiks']->firstWhere('id', $abk['selectedPeriodeId'])?->nama_periode ?? 'Semester')));
            $periodeSlug = trim((string) $periodeSlug, '_');
        }

        if (empty($abk['isLeaderRekap'])) {
            $baseName = explode(',', (string) $authUser->name)[0] ?? $authUser->name;
            $safeStaffName = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $baseName), '_');
            $fileName = 'Rekapitulasi_Kinerja_' . ($safeStaffName ?: 'Staff') . '_' . $periodeSlug . '.xlsx';
        } else {
            $targetUnit = trim((string) ($abk['selectedUnit'] ?? ''));
            if ($targetUnit === '' && !$this->isPureAdminOrRektorat($authUser)) {
                $targetUnit = trim((string) ($authUser->unit ?? ''));
                if ($targetUnit === '' && $abk['availableUnits']->count() === 1) {
                    $targetUnit = (string) $abk['availableUnits']->first();
                }
            }

            if ($targetUnit !== '' && $targetUnit !== '-') {
                $safeUnit = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $targetUnit), '_');
                $fileName = 'Rekapitulasi_Kinerja_' . $safeUnit . '_' . $periodeSlug . '.xlsx';
            } else {
                $fileName = 'Rekapitulasi_Kinerja_UIS_' . $periodeSlug . '.xlsx';
            }
        }
        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    /**
     * Build base query for Rekapitulasi based on filters and user role.
     */
    private function buildRekapQuery(Request $request)
    {
        $authUser = Auth::user();
        $query = Kegiatan::with(['user', 'periodeAkademik', 'taggedUsers']);

        $isPureAdminOrRektorat = $this->isPureAdminOrRektorat($authUser);

        if (!$request->filled('jabatan') && !$isPureAdminOrRektorat) {
            $subordinateIds = $this->getDirectSubordinatesQuery($authUser)->pluck('id')->toArray();
            $query->where(function ($q) use ($subordinateIds) {
                $q->whereIn('user_id', $subordinateIds)
                  ->orWhereHas('taggedUsers', function ($qu) use ($subordinateIds) {
                      $qu->whereIn('users.id', $subordinateIds);
                  });
            });
        }

        $filterType = $request->input('filter_type', 'periode');
        $startDate = $request->input('tanggal_mulai') ?: $request->input('start_date');
        $endDate = $request->input('tanggal_selesai') ?: $request->input('end_date');

        if ($filterType === 'range' || (!$request->filled('periode_akademik_id') && ($startDate || $endDate))) {
            if ($startDate && $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('tanggal_mulai', [$startDate, $endDate])
                      ->orWhereBetween('tanggal_selesai', [$startDate, $endDate])
                      ->orWhereBetween('estimasi_tanggal_mulai', [$startDate, $endDate])
                      ->orWhereBetween('estimasi_tanggal_selesai', [$startDate, $endDate])
                      ->orWhere(function ($sub) use ($startDate, $endDate) {
                          $sub->whereDate('created_at', '>=', $startDate)
                              ->whereDate('created_at', '<=', $endDate);
                      });
                });
            } elseif ($startDate) {
                $query->where(function ($q) use ($startDate) {
                    $q->whereDate('tanggal_mulai', '>=', $startDate)
                      ->orWhereDate('estimasi_tanggal_mulai', '>=', $startDate)
                      ->orWhereDate('created_at', '>=', $startDate);
                });
            } elseif ($endDate) {
                $query->where(function ($q) use ($endDate) {
                    $q->whereDate('tanggal_selesai', '<=', $endDate)
                      ->orWhereDate('estimasi_tanggal_selesai', '<=', $endDate)
                      ->orWhereDate('created_at', '<=', $endDate);
                });
            }
        } else {
            if ($request->filled('periode_akademik_id')) {
                $query->where('periode_akademik_id', $request->periode_akademik_id);
            }
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('status_filter')) {
            $st = $request->status_filter;
            if ($st === 'belum_selesai') {
                $query->whereNotIn('status', ['Disetujui', 'Selesai']);
            } elseif ($st === 'terlambat') {
                $nowStr = now()->format('Y-m-d');
                $query->where(function ($q) use ($nowStr) {
                    $q->where(function ($sub) use ($nowStr) {
                        $sub->whereNotIn('status', ['Disetujui', 'Selesai'])
                            ->whereNotNull('estimasi_tanggal_selesai')
                            ->where('estimasi_tanggal_selesai', '<', $nowStr);
                    })->orWhere(function ($sub) {
                        $sub->whereIn('status', ['Disetujui', 'Selesai'])
                            ->whereNotNull('estimasi_tanggal_selesai')
                            ->whereNotNull('tanggal_selesai')
                            ->whereColumn('tanggal_selesai', '>', 'estimasi_tanggal_selesai');
                    });
                });
            } elseif ($st === 'proses') {
                $query->whereIn('status', ['Proses', 'Berjalan', 'Di-pause']);
            } elseif ($st === 'menunggu_validasi') {
                $query->where('status', 'Menunggu Validasi');
            } elseif ($st === 'perlu_revisi') {
                $query->where('status', 'Perlu Revisi');
            } elseif ($st === 'belum_dimulai') {
                $query->where(function($q) {
                    $q->whereNull('status')->orWhere('status', 'Belum Dimulai');
                });
            } elseif ($st === 'selesai' || $st === 'disetujui') {
                $query->whereIn('status', ['Disetujui', 'Selesai']);
            }
        }

        if ($request->filled('jabatan')) {
            $filterValue = $request->jabatan;
            if (is_numeric($filterValue)) {
                $query->where(function ($q) use ($filterValue) {
                    $q->whereHas('taggedUsers', function ($qu) use ($filterValue) {
                        $qu->where('users.id', $filterValue);
                    })->orWhere(function ($sub) use ($filterValue) {
                        $sub->doesntHave('taggedUsers')
                            ->where('user_id', $filterValue);
                    });
                });
            } else {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('taggedUsers', function ($qt) use ($request) {
                        $qt->where('jabatan', $request->jabatan);
                    })->orWhere(function ($sub) use ($request) {
                        $sub->doesntHave('taggedUsers')
                            ->whereHas('user', function ($qu) use ($request) {
                                $qu->where('jabatan', $request->jabatan);
                            });
                    });
                });
            }
        }

        return $query;
    }

    /**
     * Calculate KPI counts and performance analysis for given query.
     */
    private function calculateRekapStats($query)
    {
        $nowStr = now()->format('Y-m-d');
        $selesaiStatuses = ['Disetujui', 'Selesai', 'Menunggu Validasi', 'Menunggu'];
        $prosesStatuses = ['Proses', 'Berjalan', 'Di-pause', 'Perlu Revisi'];

        $total = (clone $query)->count();
        $belum = (clone $query)->where(function($q) {
            $q->whereNull('status')->orWhere('status', 'Belum Dimulai');
        })->count();
        $proses = (clone $query)->whereIn('status', $prosesStatuses)->count();
        $selesai = (clone $query)->whereIn('status', $selesaiStatuses)->count();
        $terlambat = (clone $query)->where(function ($q) use ($nowStr, $selesaiStatuses) {
            $q->where(function ($sub) use ($nowStr, $selesaiStatuses) {
                $sub->where(function ($s) use ($selesaiStatuses) {
                        $s->whereNull('status')->orWhereNotIn('status', $selesaiStatuses);
                    })
                    ->whereNotNull('estimasi_tanggal_selesai')
                    ->where('estimasi_tanggal_selesai', '<', $nowStr);
            })->orWhere(function ($sub) use ($selesaiStatuses) {
                $sub->whereIn('status', $selesaiStatuses)
                    ->whereNotNull('estimasi_tanggal_selesai')
                    ->whereNotNull('tanggal_selesai')
                    ->whereColumn('tanggal_selesai', '>', 'estimasi_tanggal_selesai');
            });
        })->count();
        $percent = $total > 0 ? round(($selesai / $total) * 100) : 0;

        $predikat = 'Sangat Kurang';
        if ($percent >= 90) {
            $predikat = 'Sangat Baik';
        } elseif ($percent >= 75) {
            $predikat = 'Baik';
        } elseif ($percent >= 60) {
            $predikat = 'Cukup';
        } elseif ($percent >= 40) {
            $predikat = 'Kurang';
        }

        return [
            'total' => $total,
            'belum' => $belum,
            'proses' => $proses,
            'terlambat' => $terlambat,
            'selesai' => $selesai,
            'percent' => $percent,
            'predikat' => $predikat,
        ];
    }

    /**
     * Get DataTable source and overall rekap counts for Rencana Kerja Tab.
     */
    public function getData(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $query = RencanaKerja::with(['user', 'periodeAkademik', 'taggedUsers']);

        $isPureAdminOrRektorat = $this->isPureAdminOrRektorat($authUser);

        if (!$isPureAdminOrRektorat) {
            $subordinateIds = $this->getDirectSubordinatesQuery($authUser)->pluck('id')->toArray();
            if (!$request->filled('jabatan')) {
                $query->where(function ($q) use ($subordinateIds) {
                    $q->whereIn('user_id', $subordinateIds)
                      ->orWhereHas('taggedUsers', function ($qu) use ($subordinateIds) {
                          $qu->whereIn('users.id', $subordinateIds);
                      });
                });
            }
        }

        if ($request->filled('periode_akademik_id')) {
            $query->where('periode_akademik_id', $request->periode_akademik_id);
        }

        if ($request->filled('jabatan')) {
            $filterValue = $request->jabatan;
            if (is_numeric($filterValue)) {
                $query->where(function ($q) use ($filterValue) {
                    $q->where('user_id', $filterValue)
                      ->orWhereHas('taggedUsers', function ($qu) use ($filterValue) {
                          $qu->where('users.id', $filterValue);
                      });
                });
            } else {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($qu) use ($request) {
                        $qu->where('jabatan', $request->jabatan);
                    })->orWhereHas('taggedUsers', function ($qt) use ($request) {
                        $qt->where('jabatan', $request->jabatan);
                    });
                });
            }
        }

        $nowStr = now()->format('Y-m-d');
        $total = (clone $query)->count();
        $belum = (clone $query)->where(function($q) {
            $q->whereNull('status')->orWhere('status', 'Belum Dimulai');
        })->count();
        $proses = (clone $query)->whereIn('status', ['Proses', 'Berjalan', 'Di-pause'])->count();
        $selesai = (clone $query)->whereIn('status', ['Disetujui', 'Selesai'])->count();
        $terlambat = (clone $query)->where(function ($q) use ($nowStr) {
            $q->where(function ($sub) use ($nowStr) {
                $sub->whereNotIn('status', ['Disetujui', 'Selesai'])
                    ->whereNotNull('estimasi_tanggal_selesai')
                    ->where('estimasi_tanggal_selesai', '<', $nowStr);
            })->orWhere(function ($sub) {
                $sub->whereIn('status', ['Disetujui', 'Selesai'])
                    ->whereNotNull('estimasi_tanggal_selesai')
                    ->whereNotNull('tanggal_selesai')
                    ->whereColumn('tanggal_selesai', '>', 'estimasi_tanggal_selesai');
            });
        })->count();
        $percent = $total > 0 ? round(($selesai / $total) * 100) : 0;

        // Tentukan subIds untuk filter tampilan kolom pembuat (reuse dari subordinateIds di atas)
        if ($isPureAdminOrRektorat) {
            $subIds = null; // null = tampilkan semua
        } elseif ($request->filled('jabatan') && is_numeric($request->jabatan)) {
            $subIds = [(int) $request->jabatan];
        } else {
            // $subordinateIds sudah dihitung di atas (baris filter query), reuse
            $subIds = $subordinateIds ?? $this->getDirectSubordinatesQuery($authUser)->pluck('id')->toArray();
        }

        return DataTables::of($query)
            ->addColumn('pembuat', function ($row) use ($subIds) {
                if ($row->taggedUsers && $row->taggedUsers->count() > 0) {
                    $visible = $subIds !== null
                        ? $row->taggedUsers->filter(fn($u) => in_array($u->id, $subIds))
                        : $row->taggedUsers;
                    if ($visible->count() > 0) {
                        return $visible->map(function ($u) {
                            return $u->name . ($u->jabatan ? ' (' . $u->jabatan . ')' : '');
                        })->implode(', ');
                    }
                }
                return $row->user ? $row->user->name . ' (' . ($row->user->jabatan ?? '-') . ')' : '-';
            })
            ->addColumn('rekan_kerja', function ($row) {
                if ($row->taggedUsers->count() > 0) {
                    return $row->taggedUsers->pluck('name')->implode(', ');
                }
                return '-';
            })
            ->addColumn('estimasi_waktu', function ($row) {
                $html = '<div class="small">';
                if ($row->estimasi_tanggal_mulai && $row->estimasi_tanggal_selesai) {
                    $html .= '<div class="fw-semibold text-dark"><i class="bi bi-calendar3 me-1 text-secondary"></i>' . date('d/m/Y', strtotime($row->estimasi_tanggal_mulai)) . ' - ' . date('d/m/Y', strtotime($row->estimasi_tanggal_selesai)) . '</div>';
                } elseif ($row->estimasi_tanggal_selesai) {
                    $html .= '<div class="fw-semibold text-dark"><i class="bi bi-calendar-event me-1 text-secondary"></i>s/d ' . date('d/m/Y', strtotime($row->estimasi_tanggal_selesai)) . '</div>';
                }
                if ($row->estimasi_jam_mulai && $row->estimasi_jam_selesai) {
                    $html .= '<div class="text-muted"><i class="bi bi-clock me-1"></i>' . substr($row->estimasi_jam_mulai, 0, 5) . ' - ' . substr($row->estimasi_jam_selesai, 0, 5) . '</div>';
                }
                if ($row->estimasi_durasi_hari || $row->estimasi_durasi_jam) {
                    $durStr = \App\Helpers\KinerjaWaktuHelper::formatDurasiTarget($row->estimasi_durasi_hari, $row->estimasi_durasi_jam);
                    if ($durStr) {
                        $html .= '<div class="mt-1"><span class="badge bg-success-subtle text-success border border-success-subtle px-1.5 py-0.5" style="font-size:0.75rem;"><i class="bi bi-stopwatch me-1"></i>Target: ' . e($durStr) . '</span></div>';
                    }
                }
                $html .= '</div>';
                return $html ?: '<span class="text-muted small">-</span>';
            })
            ->addColumn('realisasi_waktu', function ($row) {
                $html = '<div class="small">';
                $realDate = '-';
                if ($row->tanggal_mulai && $row->tanggal_selesai) {
                    $realDate = date('d/m/Y', strtotime($row->tanggal_mulai)) . ' - ' . date('d/m/Y', strtotime($row->tanggal_selesai));
                } elseif ($row->tanggal_mulai) {
                    $realDate = 'Mulai ' . date('d/m/Y', strtotime($row->tanggal_mulai));
                } elseif ($row->tanggal_selesai) {
                    $realDate = 'Selesai ' . date('d/m/Y', strtotime($row->tanggal_selesai));
                }
                if ($realDate !== '-') {
                    $html .= '<div class="fw-semibold text-dark"><i class="bi bi-calendar-check me-1 text-primary"></i>' . $realDate . '</div>';
                }
                $durasiStr = \App\Helpers\KinerjaWaktuHelper::formatDurasiRealisasi($row);
                if ($durasiStr) {
                    $html .= '<div class="mt-0.5" style="color:#0f766e;"><i class="bi bi-hourglass-split me-1"></i>Lama: <strong>' . e($durasiStr) . '</strong></div>';
                }
                $html .= '</div>';
                return $html ?: '<span class="text-muted small">-</span>';
            })
            ->addColumn('status_badge', function ($row) {
                $eval = \App\Helpers\KinerjaWaktuHelper::evaluasiKetepatanWaktu($row);
                $html = '';

                if ($row->status === 'Selesai') {
                    $html .= '<span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle me-1"></i>Selesai</span>';
                } elseif ($row->status === 'Proses' || $row->status === 'Berjalan') {
                    if ($row->is_paused) {
                        $html .= '<span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-pause-circle me-1"></i>Dijeda</span>';
                    } else {
                        $html .= '<span class="badge bg-primary px-2 py-1"><i class="bi bi-play-circle me-1"></i>Proses</span>';
                    }
                } else {
                    $html .= '<span class="badge bg-secondary px-2 py-1"><i class="bi bi-x-circle me-1"></i>Belum Dimulai</span>';
                }

                if (!empty($eval['sisa_waktu_teks'])) {
                    $sColor = 'bg-danger-subtle text-danger border-danger-subtle'; // Warna merah
                    $html .= '<div class="mt-1"><span class="badge border px-1.5 py-0.5 ' . $sColor . '" style="font-size:0.75rem;">' . e($eval['sisa_waktu_teks']) . '</span></div>';
                }

                return $html;
            })
            ->addColumn('ketepatan_badge', function ($row) {
                $eval = \App\Helpers\KinerjaWaktuHelper::evaluasiKetepatanWaktu($row);
                $res = '<div class="mb-1">' . $eval['badge_html'] . '</div>';
                $res .= '<div class="small text-muted" style="font-size:0.78rem; line-height: 1.3;"><i class="bi bi-info-circle me-1"></i>' . e($eval['keterangan']) . '</div>';
                return $res;
            })
            ->rawColumns(['pembuat', 'status_badge', 'estimasi_waktu', 'realisasi_waktu', 'ketepatan_badge'])
            ->with('rekap', [
                'total' => $total,
                'belum' => $belum,
                'proses' => $proses,
                'terlambat' => $terlambat,
                'selesai' => $selesai,
                'percent' => $percent
            ])
            ->make(true);
    }

    /**
     * Format total duration of a task in hours and minutes.
     */
    private function formatDurasiPengerjaan($item)
    {
        $durasiDetik = 0;
        $isBerjalan = false;

        if (!empty($item->waktu_mulai) && !empty($item->waktu_selesai) && $item->waktu_selesai !== '00:00:00') {
            $tglM = !empty($item->tanggal_mulai) ? $item->tanggal_mulai : now()->format('Y-m-d');
            $tglS = !empty($item->tanggal_selesai) ? $item->tanggal_selesai : $tglM;
            $startTs = strtotime($tglM . ' ' . $item->waktu_mulai);
            $endTs = strtotime($tglS . ' ' . $item->waktu_selesai);
            if ($endTs > $startTs) {
                $durasiDetik = $endTs - $startTs;
            } else {
                $tDiff = strtotime($item->waktu_selesai) - strtotime($item->waktu_mulai);
                if ($tDiff > 0) $durasiDetik = $tDiff;
            }
        }

        if ($durasiDetik <= 0 && !empty($item->durasi_detik) && $item->durasi_detik > 0) {
            $durasiDetik = (int) $item->durasi_detik;
        }

        if ($durasiDetik <= 0 && in_array($item->status, ['Proses', 'Berjalan'])) {
            if (!empty($item->waktu_mulai)) {
                $tglM = !empty($item->tanggal_mulai) ? $item->tanggal_mulai : now()->format('Y-m-d');
                $diff = time() - strtotime($tglM . ' ' . $item->waktu_mulai);
                if ($diff > 0) {
                    $durasiDetik = $diff;
                    $isBerjalan = true;
                }
            } elseif (!empty($item->last_started_at)) {
                $diff = (int) abs(now()->diffInSeconds($item->last_started_at));
                if ($diff > 0) {
                    $durasiDetik = (int) $diff + (int) ($item->durasi_detik ?? 0);
                    $isBerjalan = true;
                }
            }
        }

        if ($durasiDetik <= 0 && !empty($item->tanggal_mulai) && !empty($item->tanggal_selesai)) {
            $d1 = strtotime($item->tanggal_mulai);
            $d2 = strtotime($item->tanggal_selesai);
            if ($d2 >= $d1) {
                $days = floor(($d2 - $d1) / 86400) + 1;
                $durasiDetik = $days * 8 * 3600;
            }
        }

        if ($durasiDetik <= 0) {
            return null;
        }

        $h = floor($durasiDetik / 3600);
        $m = floor(($durasiDetik % 3600) / 60);

        if ($h > 0 && $m > 0) {
            $str = $h . ' jam ' . $m . ' menit';
        } elseif ($h > 0) {
            $str = $h . ' jam';
        } elseif ($m > 0) {
            $str = $m . ' menit';
        } else {
            $str = '< 1 menit';
        }

        return $isBerjalan ? $str . ' (berjalan)' : $str;
    }

    /**
     * Resolve metadata text labels for export.
     */
    private function resolveMetaTexts(Request $request)
    {
        $filterType = $request->input('filter_type', 'periode');
        $startDate = $request->input('tanggal_mulai') ?: $request->input('start_date');
        $endDate = $request->input('tanggal_selesai') ?: $request->input('end_date');

        $periodeText = 'SEMUA PERIODE';
        if ($filterType === 'range' || (!$request->filled('periode_akademik_id') && ($startDate || $endDate))) {
            if ($startDate && $endDate) {
                $periodeText = date('d/m/Y', strtotime($startDate)) . ' s/d ' . date('d/m/Y', strtotime($endDate));
            } elseif ($startDate) {
                $periodeText = 'DARI ' . date('d/m/Y', strtotime($startDate));
            } elseif ($endDate) {
                $periodeText = 'SAMPAI ' . date('d/m/Y', strtotime($endDate));
            } else {
                $periodeText = 'RENTANG TANGGAL (SEMUA)';
            }
        } elseif ($request->filled('periode_akademik_id') && ($p = PeriodeAkademik::find($request->periode_akademik_id))) {
            $periodeText = strtoupper($p->nama_periode);
        }

        $kategoriText = 'SEMUA KEGIATAN';
        if ($request->filled('kategori')) {
            $kategoriText = strtoupper($request->kategori);
        }

        $statusFilterText = 'SEMUA STATUS';
        if ($request->filled('status_filter')) {
            $statusMap = [
                'belum_selesai' => 'BELUM SELESAI (SEMUA KENDALA)',
                'terlambat' => 'TERLAMBAT (LEWAT ESTIMASI)',
                'proses' => 'SEDANG PROSES',
                'belum_dimulai' => 'BELUM DIMULAI',
                'selesai' => 'SUDAH SELESAI',
            ];
            $statusFilterText = $statusMap[$request->status_filter] ?? strtoupper($request->status_filter);
        }

        $staffText = 'SEMUA PEGAWAI';
        if ($request->filled('jabatan')) {
            if (is_numeric($request->jabatan) && ($targetU = User::find($request->jabatan))) {
                $staffText = strtoupper($targetU->name . ' (' . ($targetU->jabatan ?? '-') . ')');
            } else {
                $staffText = strtoupper($request->jabatan);
            }
        } elseif (!$this->isPureAdminOrRektorat(Auth::user())) {
            if (Auth::user()->isPimpinanUnit() && !empty(Auth::user()->unit)) {
                $staffText = 'SEMUA PEGAWAI UNIT ' . strtoupper(Auth::user()->unit);
            } else {
                $staffText = strtoupper(Auth::user()->name . ' (' . (Auth::user()->jabatan ?? '-') . ')');
            }
        }

        return [$periodeText, $kategoriText, $statusFilterText, $staffText];
    }

    /**
     * Export Rekapitulasi Capaian & Analisis Kendala to Excel.
     */
    public function exportExcel(Request $request)
    {
        $authUser = Auth::user();
        $query = $this->buildRekapQuery($request);
        $rekap = $this->calculateRekapStats($query);
        $items = $query->latest()->get();

        [$periodeText, $kategoriText, $statusFilterText, $staffText] = $this->resolveMetaTexts($request);

        // Tentukan subordinateIds agar Excel hanya menampilkan tagged users dari unit yang relevan
        $isPureAdminOrRektorat = $this->isPureAdminOrRektorat($authUser);
        if ($isPureAdminOrRektorat) {
            $excelSubIds = null;
        } elseif ($request->filled('jabatan') && is_numeric($request->jabatan)) {
            $excelSubIds = [(int) $request->jabatan];
        } else {
            $excelSubIds = $this->getDirectSubordinatesQuery($authUser)->pluck('id')->toArray();
        }

        $spreadsheet = new Spreadsheet();

        // =========================================================================
        // SHEET 1: DAFTAR KEGIATAN (Detail Data & Realisasi Kinerja)
        // =========================================================================
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Daftar Kegiatan');

        // Row 1: Institution Header
        $sheet1->mergeCells('A1:H1');
        $sheet1->setCellValue('A1', 'UNIVERSITAS IBNU SINA');
        $sheet1->getStyle('A1:H1')->getFont()->setName('Arial')->setSize(11)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet1->getStyle('A1:H1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF15432D');
        $sheet1->getStyle('A1:H1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet1->getRowDimension(1)->setRowHeight(24);

        // Row 2: Title
        $sheet1->mergeCells('A2:H2');
        $sheet1->setCellValue('A2', 'REKAPITULASI CAPAIAN & REALISASI KINERJA');
        $sheet1->getStyle('A2:H2')->getFont()->setName('Arial')->setSize(13)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet1->getStyle('A2:H2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF15432D');
        $sheet1->getStyle('A2:H2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet1->getRowDimension(2)->setRowHeight(28);

        // Rows 4-5: Compact filter metadata
        foreach (['A4:B4', 'C4:D4', 'E4:F4', 'G4:H4', 'A5:B5', 'C5:D5', 'E5:F5', 'G5:H5'] as $range) {
            $sheet1->mergeCells($range);
        }
        $sheet1->fromArray([
            ['PERIODE / WAKTU :', null, $periodeText, null, 'STATUS :', null, $statusFilterText, null],
            ['KATEGORI :', null, $kategoriText, null, 'PEGAWAI :', null, $staffText, null],
        ], null, 'A4');
        $sheet1->getStyle('A4:H5')->getFont()->setName('Arial')->setSize(9.5)->setBold(true)->getColor()->setARGB('FF15432D');
        $sheet1->getStyle('A4:H5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF0FDF4');
        $sheet1->getStyle('A4:H5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet1->getStyle('A4:H5')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF86EFAC');
        $sheet1->getRowDimension(4)->setRowHeight(22);
        $sheet1->getRowDimension(5)->setRowHeight(30);

        // Row 6: Data Table Headers
        $tableHeaders = [
            'A6' => 'NO',
            'B6' => 'KATEGORI',
            'C6' => 'URAIAN KEGIATAN / TUGAS',
            'D6' => 'PEGAWAI / JABATAN',
            'E6' => 'ESTIMASI WAKTU',
            'F6' => 'REALISASI WAKTU',
            'G6' => 'STATUS',
            'H6' => 'ANALISIS KENDALA & TINDAK LANJUT',
        ];
        foreach ($tableHeaders as $cell => $val) {
            $sheet1->setCellValue($cell, $val);
        }
        $sheet1->getStyle('A6:H6')->getFont()->setName('Arial')->setSize(9)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet1->getStyle('A6:H6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF15432D');
        $sheet1->getStyle('A6:H6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet1->getRowDimension(6)->setRowHeight(25);

        // Rows 7+: Data Rows
        $rowNum = 7;
        $no = 1;
        foreach ($items as $item) {
            $isSelesai = $item->status === 'Selesai';
            $eval = \App\Helpers\KinerjaWaktuHelper::evaluasiKetepatanWaktu($item);
            $isTerlambat = $eval['is_terlambat'];

            $kat = (!$item->kategori || $item->kategori === 'Rencana Kerja') ? 'Rutinitas' : $item->kategori;

            if ($item->taggedUsers && $item->taggedUsers->count() > 0) {
                $staffParts = [];
                // Filter tagged users: hanya tampilkan bawahan unit kepala yang login
                $visibleTaggedExcel = $excelSubIds !== null
                    ? $item->taggedUsers->filter(fn($u) => in_array($u->id, $excelSubIds))
                    : $item->taggedUsers;
                $sourceUsers = $visibleTaggedExcel->count() > 0 ? $visibleTaggedExcel : collect([$item->user])->filter();
                foreach ($sourceUsers as $tUser) {
                    $part = $tUser->name;
                    if (!empty($tUser->jabatan)) {
                        $part .= "\n(" . $tUser->jabatan . ')';
                    }
                    $staffParts[] = $part;
                }
                $staffInfo = implode("\n", $staffParts);
            } else {
                $staffInfo = $item->user ? $item->user->name : '-';
                if ($item->user && $item->user->jabatan) {
                    $staffInfo .= "\n(" . $item->user->jabatan . ')';
                }
            }

            $estFormatted = '-';
            if ($item->estimasi_tanggal_mulai && $item->estimasi_tanggal_selesai) {
                $estFormatted = date('d/m/Y', strtotime($item->estimasi_tanggal_mulai)) . ' - ' . date('d/m/Y', strtotime($item->estimasi_tanggal_selesai));
            } elseif ($item->estimasi_tanggal_selesai) {
                $estFormatted = 's/d ' . date('d/m/Y', strtotime($item->estimasi_tanggal_selesai));
            }

            if ($item->estimasi_jam_mulai && $item->estimasi_jam_selesai) {
                $jamStr = substr($item->estimasi_jam_mulai, 0, 5) . ' - ' . substr($item->estimasi_jam_selesai, 0, 5) . ' WIB';
                $estFormatted = ($estFormatted !== '-' ? $estFormatted . "\n" : '') . $jamStr;
            }

            if ($item->estimasi_durasi_hari || $item->estimasi_durasi_jam) {
                $durTarget = \App\Helpers\KinerjaWaktuHelper::formatDurasiTarget($item->estimasi_durasi_hari, $item->estimasi_durasi_jam);
                if ($durTarget) {
                    $estFormatted = ($estFormatted !== '-' ? $estFormatted . "\n" : '') . "Target Durasi: " . $durTarget;
                }
            }

            $realFormatted = '-';
            if ($item->tanggal_mulai && $item->tanggal_selesai) {
                $realFormatted = date('d/m/Y', strtotime($item->tanggal_mulai)) . ' - ' . date('d/m/Y', strtotime($item->tanggal_selesai));
            } elseif ($item->tanggal_mulai) {
                $realFormatted = 'Mulai ' . date('d/m/Y', strtotime($item->tanggal_mulai));
            } elseif ($item->tanggal_selesai) {
                $realFormatted = 'Selesai ' . date('d/m/Y', strtotime($item->tanggal_selesai));
            }

            if ($item->waktu_selesai && $item->waktu_selesai !== '00:00:00') {
                $realFormatted = ($realFormatted !== '-' ? $realFormatted . ' ' : '') . '(' . substr($item->waktu_selesai, 0, 5) . ' WIB)';
            }

            $durasiStr = \App\Helpers\KinerjaWaktuHelper::formatDurasiRealisasi($item);
            if ($durasiStr) {
                if ($realFormatted === '-') {
                    $realFormatted = "Lama Pengerjaan:\n" . $durasiStr;
                } else {
                    $realFormatted .= "\nLama Pengerjaan:\n" . $durasiStr;
                }
            }

            $statusText = $item->status ?? 'Belum Dimulai';

            $kendalaParts = [];
            $kendalaParts[] = '[' . strtoupper($eval['sublabel']) . '] ' . $eval['keterangan'];

            if ($item->alasan_pause) {
                $kendalaParts[] = "[ALASAN PAUSE] " . $item->alasan_pause;
            }
            if ($item->rencana_tindak_lanjut) {
                $kendalaParts[] = "[TINDAK LANJUT] " . trim(strip_tags($item->rencana_tindak_lanjut));
            }
            $kendalaText = implode("\n", $kendalaParts);

            $sheet1->setCellValue('A' . $rowNum, $no++);
            $sheet1->setCellValue('B' . $rowNum, $kat);
            $sheet1->setCellValue('C' . $rowNum, $item->uraian_tugas ?: '-');
            $sheet1->setCellValue('D' . $rowNum, $staffInfo);
            $sheet1->setCellValue('E' . $rowNum, $estFormatted);
            $sheet1->setCellValue('F' . $rowNum, $realFormatted);
            $sheet1->setCellValue('G' . $rowNum, $statusText);
            $sheet1->setCellValue('H' . $rowNum, trim($kendalaText));

            $sheet1->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
            $sheet1->getStyle('B' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
            $sheet1->getStyle('C' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);
            $sheet1->getStyle('D' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);
            $sheet1->getStyle('E' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
            $sheet1->getStyle('F' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
            $sheet1->getStyle('G' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_TOP);
            $sheet1->getStyle('H' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);

            // Berikan warna latar dan teks pada STATUS agar mudah dipahami
            $statusFill = 'FFF1F5F9'; // default light gray
            $statusFont = 'FF475569'; // default slate gray

            if ($isSelesai) {
                $statusFill = 'FFDCFCE7'; // light green
                $statusFont = 'FF15803D'; // dark green
            } elseif ($item->status === 'Berjalan' || $item->status === 'Proses') {
                $statusFill = 'FFDBEAFE'; // light blue
                $statusFont = 'FF1D4ED8'; // dark blue
            } elseif ($item->status === 'Di-pause') {
                $statusFill = 'FFFEF3C7'; // light amber
                $statusFont = 'FFB45309'; // dark amber
            }

            $sheet1->getStyle('G' . $rowNum)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB($statusFill);
            $sheet1->getStyle('G' . $rowNum)->getFont()
                ->setBold(true)
                ->getColor()->setARGB($statusFont);

            if ($eval['is_terlambat']) {
                $sheet1->getStyle('H' . $rowNum)->getFont()->getColor()->setARGB('FFDC2626');
            } elseif ($eval['is_lebih_cepat']) {
                $sheet1->getStyle('H' . $rowNum)->getFont()->getColor()->setARGB('FF0284C7');
            } elseif ($eval['is_on_time'] && $isSelesai) {
                $sheet1->getStyle('H' . $rowNum)->getFont()->getColor()->setARGB('FF15803D');
            }

            $rowNum++;
        }

        if ($items->isEmpty()) {
            $sheet1->mergeCells('A7:H7');
            $sheet1->setCellValue('A7', 'Tidak ada data kegiatan yang sesuai dengan filter yang dipilih.');
            $sheet1->getStyle('A7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet1->getRowDimension(7)->setRowHeight(30);
            $rowNum = 8;
        }

        $lastRow = max(6, $rowNum - 1);
        $sheet1->getStyle('A6:H' . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        $sheet1->getStyle('C7:D' . $lastRow)->getAlignment()->setWrapText(true);
        $sheet1->getStyle('H7:H' . $lastRow)->getAlignment()->setWrapText(true);

        // Keterangan / Legend di bagian bawah Sheet 1
        $legRow = $rowNum + 1;
        $sheet1->mergeCells('A' . $legRow . ':H' . $legRow);
        $sheet1->setCellValue('A' . $legRow, 'KETERANGAN STATUS & PREDIKAT KINERJA');
        $sheet1->getStyle('A' . $legRow . ':H' . $legRow)->getFont()->setName('Arial')->setSize(9.5)->setBold(true)->getColor()->setARGB('FF15432D');
        $sheet1->getStyle('A' . $legRow . ':H' . $legRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');
        $sheet1->getStyle('A' . $legRow . ':H' . $legRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet1->getStyle('A' . $legRow . ':H' . $legRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        $sheet1->getRowDimension($legRow)->setRowHeight(22);

        $legRow1 = $legRow + 1;
        $sheet1->mergeCells('A' . $legRow1 . ':H' . $legRow1);
        $sheet1->setCellValue('A' . $legRow1, 'Indikator Status: [SELESAI (Hijau)] Kegiatan tuntas  |  [PROSES (Biru)] Sedang berjalan  |  [DI-PAUSE (Kuning)] Dihentikan sementara  |  [BELUM MULAI (Abu)] Belum dieksekusi  |  [TERLAMBAT (Merah)] Melewati batas estimasi.');
        $sheet1->getStyle('A' . $legRow1)->getFont()->setSize(8.5)->getColor()->setARGB('FF334155');
        $sheet1->getStyle('A' . $legRow1 . ':H' . $legRow1)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');

        $legRow2 = $legRow1 + 1;
        $sheet1->mergeCells('A' . $legRow2 . ':H' . $legRow2);
        $sheet1->setCellValue('A' . $legRow2, 'Kriteria Predikat: Sangat Baik (90% - 100%)  |  Baik (75% - 89%)  |  Cukup (60% - 74%)  |  Kurang (40% - 59%)  |  Sangat Kurang (< 40%).  (Detail matriks diagnosis lengkap tersedia pada Sheet "Analisis Kinerja")');
        $sheet1->getStyle('A' . $legRow2)->getFont()->setSize(8.5)->getColor()->setARGB('FF334155');
        $sheet1->getStyle('A' . $legRow2 . ':H' . $legRow2)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');

        // Column Widths Sheet 1
        $colWidths = [
            'A' => 6,
            'B' => 16,
            'C' => 38,
            'D' => 26,
            'E' => 24,
            'F' => 24,
            'G' => 16,
            'H' => 38,
        ];
        foreach ($colWidths as $col => $w) {
            $sheet1->getColumnDimension($col)->setWidth($w);
        }

        // =========================================================================
        // SHEET 2: HASIL ANALISIS & DIAGNOSIS KINERJA (Dipisahkan Sheet-nya)
        // =========================================================================
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Analisis Kinerja');

        // Row 1: Header
        $sheet2->mergeCells('A1:H1');
        $sheet2->setCellValue('A1', 'UNIVERSITAS IBNU SINA');
        $sheet2->getStyle('A1:H1')->getFont()->setName('Arial')->setSize(11)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet2->getStyle('A1:H1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF15432D');
        $sheet2->getStyle('A1:H1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getRowDimension(1)->setRowHeight(24);

        // Row 2: Title
        $sheet2->mergeCells('A2:H2');
        $sheet2->setCellValue('A2', 'HASIL ANALISIS & DIAGNOSIS KINERJA PEGAWAI');
        $sheet2->getStyle('A2:H2')->getFont()->setName('Arial')->setSize(13)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet2->getStyle('A2:H2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF15432D');
        $sheet2->getStyle('A2:H2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getRowDimension(2)->setRowHeight(28);

        // Rows 4-5: Compact filter metadata
        foreach (['A4:B4', 'C4:D4', 'E4:F4', 'G4:H4', 'A5:B5', 'C5:D5', 'E5:F5', 'G5:H5'] as $range) {
            $sheet2->mergeCells($range);
        }
        $sheet2->fromArray([
            ['PERIODE / WAKTU :', null, $periodeText, null, 'STATUS :', null, $statusFilterText, null],
            ['KATEGORI :', null, $kategoriText, null, 'PEGAWAI :', null, $staffText, null],
        ], null, 'A4');
        $sheet2->getStyle('A4:H5')->getFont()->setName('Arial')->setSize(9.5)->setBold(true)->getColor()->setARGB('FF15432D');
        $sheet2->getStyle('A4:H5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF0FDF4');
        $sheet2->getStyle('A4:H5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet2->getStyle('A4:H5')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF86EFAC');
        $sheet2->getRowDimension(4)->setRowHeight(22);
        $sheet2->getRowDimension(5)->setRowHeight(30);

        // Row 6: KPI Header
        $sheet2->mergeCells('A6:H6');
        $sheet2->setCellValue('A6', '1. RINGKASAN CAPAIAN & EVALUASI KINERJA');
        $sheet2->getStyle('A6:H6')->getFont()->setName('Arial')->setSize(10.5)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet2->getStyle('A6:H6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF15432D');
        $sheet2->getStyle('A6:H6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getRowDimension(6)->setRowHeight(24);

        // Row 7: KPI Headers
        $kpiHeaders = [
            'A7' => 'TOTAL TUGAS',
            'B7' => 'BELUM MULAI',
            'C7' => 'SEDANG PROSES',
            'D7' => 'TERLAMBAT (KENDALA)',
            'E7' => 'SUDAH SELESAI',
            'F7' => '% CAPAIAN KERJA',
            'G7' => 'PREDIKAT KINERJA',
            'H7' => 'STATUS EVALUASI',
        ];
        foreach ($kpiHeaders as $cell => $val) {
            $sheet2->setCellValue($cell, $val);
        }
        $sheet2->getStyle('A7:H7')->getFont()->setName('Arial')->setSize(8.5)->setBold(true)->getColor()->setARGB('FF334155');
        $sheet2->getStyle('A7:H7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');
        $sheet2->getStyle('A7:H7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getStyle('A7:H7')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        $sheet2->getRowDimension(7)->setRowHeight(20);

        // Row 8: KPI Values
        $sheet2->setCellValue('A8', $rekap['total']);
        $sheet2->setCellValue('B8', $rekap['belum']);
        $sheet2->setCellValue('C8', $rekap['proses']);
        $sheet2->setCellValue('D8', $rekap['terlambat']);
        $sheet2->setCellValue('E8', $rekap['selesai']);
        $sheet2->setCellValue('F8', $rekap['percent'] . '%');
        $sheet2->setCellValue('G8', $rekap['predikat']);
        $sheet2->setCellValue('H8', $rekap['selesai'] . ' dari ' . $rekap['total'] . ' Selesai');

        $sheet2->getStyle('A8:F8')->getFont()->setName('Arial')->setSize(12)->setBold(true);
        $sheet2->getStyle('G8:H8')->getFont()->setName('Arial')->setSize(10)->setBold(true);
        $sheet2->getStyle('A8')->getFont()->getColor()->setARGB('FF0284C7'); // Cyan
        $sheet2->getStyle('B8')->getFont()->getColor()->setARGB('FF64748B'); // Gray
        $sheet2->getStyle('C8')->getFont()->getColor()->setARGB('FF2563EB'); // Blue
        $sheet2->getStyle('D8')->getFont()->getColor()->setARGB('FFDC2626'); // Red
        $sheet2->getStyle('E8')->getFont()->getColor()->setARGB('FF16A34A'); // Green
        $sheet2->getStyle('F8')->getFont()->getColor()->setARGB('FF15803D'); // Dark Green
        $sheet2->getStyle('G8')->getFont()->getColor()->setARGB('FF15803D');
        $sheet2->getStyle('H8')->getFont()->getColor()->setARGB('FF334155');

        $sheet2->getStyle('A8:H8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getStyle('A8:H8')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        $sheet2->getRowDimension(8)->setRowHeight(28);

        // Row 9: Narasi Diagnosis
        $narasiDiagnosis = 'Kesimpulan Diagnosis: Persentase penyelesaian kegiatan mencapai ' . $rekap['percent'] . '%. ';
        if ($rekap['terlambat'] > 0) {
            $narasiDiagnosis .= 'Terdapat ' . $rekap['terlambat'] . ' kegiatan mengalami kendala keterlambatan melewati batas estimasi tanggal selesai. ';
        } else {
            $narasiDiagnosis .= 'Tidak ada kegiatan yang mengalami keterlambatan. ';
        }
        if ($rekap['proses'] > 0) {
            $narasiDiagnosis .= 'Sebanyak ' . $rekap['proses'] . ' kegiatan sedang dalam proses pengerjaan.';
        }
        $sheet2->mergeCells('A9:H9');
        $sheet2->setCellValue('A9', $narasiDiagnosis);
        $sheet2->getStyle('A9')->getFont()->setName('Arial')->setSize(8.5)->setItalic(true)->getColor()->setARGB('FF475569');
        $sheet2->getStyle('A9:H9')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        $sheet2->getRowDimension(9)->setRowHeight(22);

        // Row 11: Section Standar Kriteria Penilaian
        $sheet2->mergeCells('A11:H11');
        $sheet2->setCellValue('A11', '2. STANDAR KRITERIA PENILAIAN CAPAIAN KINERJA (PEDOMAN EVALUASI)');
        $sheet2->getStyle('A11:H11')->getFont()->setName('Arial')->setSize(10.5)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet2->getStyle('A11:H11')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF15432D');
        $sheet2->getStyle('A11:H11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getRowDimension(11)->setRowHeight(24);

        $critHeaders = [
            'A12' => 'NO',
            'B12' => 'PREDIKAT KINERJA',
            'C12' => 'RENTANG CAPAIAN',
            'D12' => 'KATEGORI TARGET',
            'E12' => 'DESKRIPSI STANDAR & INDIKATOR EVALUASI',
        ];
        $sheet2->mergeCells('E12:H12');
        foreach ($critHeaders as $cell => $val) {
            $sheet2->setCellValue($cell, $val);
        }
        $sheet2->getStyle('A12:H12')->getFont()->setName('Arial')->setSize(8.5)->setBold(true)->getColor()->setARGB('FF334155');
        $sheet2->getStyle('A12:H12')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');
        $sheet2->getStyle('A12:D12')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getStyle('E12:H12')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getStyle('A12:H12')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        $sheet2->getRowDimension(12)->setRowHeight(20);

        $kriteriaData = [
            [
                'no' => 1,
                'predikat' => 'Sangat Baik',
                'rentang' => '90% - 100%',
                'kategori' => 'Melampaui Target',
                'deskripsi' => 'Capaian kinerja sangat memuaskan, seluruh tugas utama terlaksana secara tepat waktu dan berkualitas prima.',
                'color' => 'FF15803D',
                'fill' => 'FFDCFCE7'
            ],
            [
                'no' => 2,
                'predikat' => 'Baik',
                'rentang' => '75% - 89%',
                'kategori' => 'Memenuhi Target',
                'deskripsi' => 'Capaian kinerja memenuhi target operasional dengan baik, sebagian besar sasaran tercapai.',
                'color' => 'FF16A34A',
                'fill' => 'FFF0FDF4'
            ],
            [
                'no' => 3,
                'predikat' => 'Cukup',
                'rentang' => '60% - 74%',
                'kategori' => 'Perlu Evaluasi',
                'deskripsi' => 'Capaian kinerja cukup memenuhi sasaran dasar, memerlukan monitoring dan tindak lanjut perbaikan kendala.',
                'color' => 'FFD97706',
                'fill' => 'FFFEF3C7'
            ],
            [
                'no' => 4,
                'predikat' => 'Kurang',
                'rentang' => '40% - 59%',
                'kategori' => 'Di Bawah Target',
                'deskripsi' => 'Capaian kinerja di bawah target minimal, memerlukan percepatan intensif dan pendampingan.',
                'color' => 'FFEA580C',
                'fill' => 'FFFFEDD5'
            ],
            [
                'no' => 5,
                'predikat' => 'Sangat Kurang',
                'rentang' => '< 40%',
                'kategori' => 'Evaluasi Khusus',
                'deskripsi' => 'Capaian kinerja jauh di bawah target standar, memerlukan evaluasi kendala mendalam dan bimbingan terfokus.',
                'color' => 'FF991B1B',
                'fill' => 'FFFEE2E2'
            ],
        ];

        $cRow = 13;
        foreach ($kriteriaData as $kd) {
            $sheet2->setCellValue('A' . $cRow, $kd['no']);
            $sheet2->setCellValue('B' . $cRow, $kd['predikat']);
            $sheet2->setCellValue('C' . $cRow, $kd['rentang']);
            $sheet2->setCellValue('D' . $cRow, $kd['kategori']);
            $sheet2->mergeCells('E' . $cRow . ':H' . $cRow);
            $sheet2->setCellValue('E' . $cRow, $kd['deskripsi']);

            $sheet2->getStyle('A' . $cRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet2->getStyle('B' . $cRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet2->getStyle('C' . $cRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet2->getStyle('D' . $cRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet2->getStyle('E' . $cRow . ':H' . $cRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);

            $sheet2->getStyle('B' . $cRow)->getFont()->setBold(true)->getColor()->setARGB($kd['color']);
            $sheet2->getStyle('B' . $cRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($kd['fill']);
            $sheet2->getStyle('A' . $cRow . ':H' . $cRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
            $sheet2->getRowDimension($cRow)->setRowHeight(22);
            $cRow++;
        }

        // Section 3: Definisi Status
        $sRow = $cRow + 1;
        $sheet2->mergeCells('A' . $sRow . ':H' . $sRow);
        $sheet2->setCellValue('A' . $sRow, '3. KETERANGAN DEFINISI STATUS & INDIKATOR KENDALA');
        $sheet2->getStyle('A' . $sRow . ':H' . $sRow)->getFont()->setName('Arial')->setSize(10.5)->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet2->getStyle('A' . $sRow . ':H' . $sRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF15432D');
        $sheet2->getStyle('A' . $sRow . ':H' . $sRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getRowDimension($sRow)->setRowHeight(24);

        $statHeadRow = $sRow + 1;
        $sheet2->setCellValue('A' . $statHeadRow, 'NO');
        $sheet2->setCellValue('B' . $statHeadRow, 'STATUS TUGAS');
        $sheet2->setCellValue('C' . $statHeadRow, 'WARNA INDIKATOR');
        $sheet2->mergeCells('D' . $statHeadRow . ':E' . $statHeadRow);
        $sheet2->setCellValue('D' . $statHeadRow, 'DEFINISI OPERASIONAL');
        $sheet2->mergeCells('F' . $statHeadRow . ':H' . $statHeadRow);
        $sheet2->setCellValue('F' . $statHeadRow, 'TINDAKAN / REKOMENDASI SISTEM');

        $sheet2->getStyle('A' . $statHeadRow . ':H' . $statHeadRow)->getFont()->setName('Arial')->setSize(8.5)->setBold(true)->getColor()->setARGB('FF334155');
        $sheet2->getStyle('A' . $statHeadRow . ':H' . $statHeadRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');
        $sheet2->getStyle('A' . $statHeadRow . ':C' . $statHeadRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getStyle('D' . $statHeadRow . ':H' . $statHeadRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getStyle('A' . $statHeadRow . ':H' . $statHeadRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
        $sheet2->getRowDimension($statHeadRow)->setRowHeight(20);

        $statusList = [
            ['no' => 1, 'nama' => 'Selesai', 'warna' => 'Hijau', 'definisi' => 'Kegiatan telah tuntas dikerjakan dan berkas bukti telah diunggah', 'tindakan' => 'Terverifikasi tuntas, dihitung dalam persentase capaian', 'color' => 'FF15803D', 'fill' => 'FFDCFCE7'],
            ['no' => 2, 'nama' => 'Sedang Proses', 'warna' => 'Biru', 'definisi' => 'Kegiatan sedang berjalan dalam tahap pengerjaan aktif oleh pegawai', 'tindakan' => 'Lanjutkan pengerjaan sesuai estimasi waktu yang direncanakan', 'color' => 'FF1D4ED8', 'fill' => 'FFDBEAFE'],
            ['no' => 3, 'nama' => 'Di-pause', 'warna' => 'Kuning', 'definisi' => 'Kegiatan dihentikan sementara waktu karena kendala atau hambatan operasional', 'tindakan' => 'Tinjau alasan pause dan selesaikan kendala agar dapat dilanjutkan', 'color' => 'FFB45309', 'fill' => 'FFFEF3C7'],
            ['no' => 4, 'nama' => 'Belum Dimulai', 'warna' => 'Abu-abu', 'definisi' => 'Kegiatan telah terjadwal namun belum dimulai pelaksanaan awalnya', 'tindakan' => 'Mulai pengerjaan kegiatan sesuai jadwal kalender akademik', 'color' => 'FF475569', 'fill' => 'FFF1F5F9'],
            ['no' => 5, 'nama' => 'Terlambat', 'warna' => 'Merah', 'definisi' => 'Kegiatan belum berstatus selesai dan telah melewati estimasi tanggal selesai', 'tindakan' => 'Perhatian khusus (kendala waktu), prioritaskan percepatan atau pengajuan perpanjangan', 'color' => 'FFDC2626', 'fill' => 'FFFEF2F2'],
        ];

        $curStatRow = $statHeadRow + 1;
        foreach ($statusList as $st) {
            $sheet2->setCellValue('A' . $curStatRow, $st['no']);
            $sheet2->setCellValue('B' . $curStatRow, $st['nama']);
            $sheet2->setCellValue('C' . $curStatRow, $st['warna']);
            $sheet2->mergeCells('D' . $curStatRow . ':E' . $curStatRow);
            $sheet2->setCellValue('D' . $curStatRow, $st['definisi']);
            $sheet2->mergeCells('F' . $curStatRow . ':H' . $curStatRow);
            $sheet2->setCellValue('F' . $curStatRow, $st['tindakan']);

            $sheet2->getStyle('A' . $curStatRow . ':C' . $curStatRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet2->getStyle('D' . $curStatRow . ':H' . $curStatRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);

            $sheet2->getStyle('B' . $curStatRow)->getFont()->setBold(true)->getColor()->setARGB($st['color']);
            $sheet2->getStyle('B' . $curStatRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($st['fill']);
            $sheet2->getStyle('A' . $curStatRow . ':H' . $curStatRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');
            $sheet2->getRowDimension($curStatRow)->setRowHeight(22);
            $curStatRow++;
        }

        // Column Widths Sheet 2
        foreach ($colWidths as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }

        // Aktifkan kembali Sheet 1 sebagai sheet default yang terbuka
        $spreadsheet->setActiveSheetIndex(0);

        $safePeriode = trim(preg_replace('/[^A-Za-z0-9\-\s]/', '', str_replace(['/', '\\'], '-', $periodeText)));
        $safeKategori = trim(preg_replace('/[^A-Za-z0-9\-\s]/', '', str_replace(['/', '\\'], '-', $kategoriText)));
        $filename = 'rekapitulasi_kinerja_' . strtolower(str_replace(' ', '_', $safeKategori ?: 'semua')) . '_' . strtolower(str_replace(' ', '_', $safePeriode ?: 'periode')) . '.xlsx';

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Resolve signers (Kepala/Atasan di kiri, Pegawai di kanan) for PDF export.
     */
    private function resolveSigners(Request $request, $items)
    {
        $authUser = Auth::user();
        $targetPegawai = null;

        if ($request->filled('jabatan')) {
            if (is_numeric($request->jabatan)) {
                $targetPegawai = User::find($request->jabatan);
            } else {
                $targetPegawai = User::where('jabatan', $request->jabatan)->first();
            }
        }

        if (!$targetPegawai && $authUser) {
            if (!$authUser->isAdmin() && !$authUser->isPimpinanRektorat()) {
                $targetPegawai = $authUser;
            } elseif ($items->isNotEmpty()) {
                $userIds = $items->pluck('user_id')->unique();
                if ($userIds->count() === 1) {
                    $targetPegawai = User::find($userIds->first());
                }
            }
        }

        if (!$targetPegawai) {
            $targetPegawai = $authUser;
        }

        // Tentukan Kepala / Atasan di sebelah kiri
        $unit = $targetPegawai ? $targetPegawai->unit : ($authUser ? $authUser->unit : null);
        $kepala = null;

        if ($targetPegawai && ($targetPegawai->isPimpinanRektorat() || str_contains(strtoupper($targetPegawai->jabatan ?? ''), 'REKTOR'))) {
            $kepalaJabatan = 'Ketua Yayasan Pendidikan Ibnu Sina Batam';
            $kepalaNama = 'H. Andi Ibrahim, B.A.';
            $kepalaNidn = '-';
        } else {
            // 1. PRIORITAS UTAMA: Ambil langsung atasan/supervisor pegawai dari hirarki DB (supervisor_id)
            if ($targetPegawai && $targetPegawai->supervisor_id) {
                $kepala = User::where('id', $targetPegawai->supervisor_id)->where('is_active', true)->first();
            }

            // 2. Jika belum ada, gunakan getDirectSupervisors()
            if (!$kepala && $targetPegawai) {
                $directSups = $targetPegawai->getDirectSupervisors();
                if ($directSups && $directSups->isNotEmpty()) {
                    $kepala = $directSups->first();
                }
            }

            // 3. Jika belum ketemu, cari pimpinan dalam unit yang sama
            if (!$kepala && !empty($unit) && $unit !== '-') {
                $kepala = User::where('unit', $unit)
                    ->when($targetPegawai, fn($q) => $q->where('id', '!=', $targetPegawai->id))
                    ->where(function ($q) {
                        $q->where('roles', 'LIKE', '%pimpinan%')
                          ->orWhere('jabatan', 'LIKE', '%KEPALA%')
                          ->orWhere('jabatan', 'LIKE', '%KA.%')
                          ->orWhere('jabatan', 'LIKE', '%DEKAN%')
                          ->orWhere('jabatan', 'LIKE', '%KETUA%')
                          ->orWhere('jabatan', 'LIKE', '%KAPRODI%');
                    })
                    ->first();
            }

            // 4. Fallback terakhir jika benar-benar tidak ada atasan
            if (!$kepala) {
                $kepala = User::where('jabatan', 'LIKE', '%REKTOR%')
                    ->where('jabatan', 'NOT LIKE', '%WAKIL%')
                    ->where('jabatan', 'NOT LIKE', '%KASIR%')
                    ->first();
            }

            if ($kepala) {
                $kepalaJabatan = $kepala->jabatan ?: 'Kepala Unit / Atasan Langsung';
                $kepalaNama = $kepala->name;
                $kepalaNidn = $kepala->nidn ?: '-';
            } else {
                $kepalaJabatan = !empty($unit) && $unit !== '-' ? 'Kepala ' . $unit : 'Kepala / Atasan Langsung';
                $kepalaNama = '...................................';
                $kepalaNidn = '-';
            }
        }

        $pegawaiLabel = 'Pegawai Yang Bersangkutan';
        if ($targetPegawai && ($targetPegawai->isPimpinanRektorat() || $targetPegawai->isAdmin())) {
            $pegawaiLabel = 'Pimpinan Universitas Ibnu Sina';
        } elseif ($targetPegawai && $targetPegawai->isPimpinanUnit()) {
            $pegawaiLabel = $targetPegawai->jabatan ?: ('Kepala Unit ' . $targetPegawai->unit);
        }

        return [
            'kepalaJabatan' => $kepalaJabatan,
            'kepalaNama'    => $kepalaNama,
            'kepalaNidn'    => $kepalaNidn,
            'pegawaiLabel'  => $pegawaiLabel,
            'pegawaiNama'   => $targetPegawai ? $targetPegawai->name : ($authUser ? $authUser->name : '...................................'),
            'pegawaiNidn'   => $targetPegawai && $targetPegawai->nidn ? $targetPegawai->nidn : ($authUser && $authUser->nidn ? $authUser->nidn : '-'),
        ];
    }

    /**
     * Export Rekapitulasi Capaian & Analisis Kendala to PDF.
     */
    public function exportPdf(Request $request)
    {
        $authUser = Auth::user();
        $query = $this->buildRekapQuery($request);
        $rekap = $this->calculateRekapStats($query);
        $items = $query->latest()->get();

        [$periodeText, $kategoriText, $statusFilterText, $staffText] = $this->resolveMetaTexts($request);
        $signer = $this->resolveSigners($request, $items);

        // Tentukan subordinateIds agar PDF hanya menampilkan tagged users dari unit yang relevan
        $isPureAdminOrRektorat = $this->isPureAdminOrRektorat($authUser);
        if ($isPureAdminOrRektorat) {
            $subordinateIds = null; // null = tampilkan semua
        } elseif ($request->filled('jabatan') && is_numeric($request->jabatan)) {
            $subordinateIds = [(int) $request->jabatan]; // filter ke 1 user spesifik
        } else {
            $subordinateIds = $this->getDirectSubordinatesQuery($authUser)->pluck('id')->toArray();
        }

        $data = [
            'items' => $items,
            'rekap' => $rekap,
            'periodeText' => $periodeText,
            'kategoriText' => $kategoriText,
            'statusFilterText' => $statusFilterText,
            'staffText' => $staffText,
            'signer' => $signer,
            'subordinateIds' => $subordinateIds, // null = semua; array = filter ke IDs tersebut
        ];

        $pdf = Pdf::loadView('pages.rekapitulasi.pdf', $data);
        $pdf->setPaper('a4', 'landscape');

        $safePeriode = trim(preg_replace('/[^A-Za-z0-9\-\s]/', '', str_replace(['/', '\\'], '-', $periodeText)));
        $safeKategori = trim(preg_replace('/[^A-Za-z0-9\-\s]/', '', str_replace(['/', '\\'], '-', $kategoriText)));
        $filename = 'rekapitulasi_kinerja_' . strtolower(str_replace(' ', '_', $safeKategori ?: 'semua')) . '_' . strtolower(str_replace(' ', '_', $safePeriode ?: 'periode')) . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Check if user is pure system admin or rektorat leader (overseeing all units).
     */
    private function isPureAdminOrRektorat($authUser): bool
    {
        if (!$authUser) {
            return false;
        }

        // Jika user sedang login menggunakan role Administrator / Super Admin (tidak sedang switch ke role jabatan/staff)
        if ($authUser->isSuperAdmin() || $authUser->isAdmin()) {
            return true;
        }

        // Jika user adalah Kepala/Pimpinan Unit (Kepala LPTI, Dekan, Kaprodi, Ka Biro, Kabid, dll),
        // maka otoritas operasionalnya dibatasi ke unit/bawahannya sendiri
        if ($authUser->isPimpinanUnit()) {
            return false;
        }

        // Pimpinan Rektorat murni (Rektor / Wakil Rektor di unit REKTORAT)
        if ($authUser->isPimpinanRektorat() && $authUser->unit === 'REKTORAT') {
            return true;
        }

        return false;
    }

    /**
     * Get query for users directly reporting to / under the given leader (Kepala).
     */
    private function getDirectSubordinatesQuery($authUser)
    {
        $ids = $this->resolveSubordinateIds($authUser);
        return User::whereIn('id', $ids)->where('is_active', true)->orderBy('name', 'asc');
    }

    /**
     * Ambil subordinate IDs untuk seorang user.
     * Prioritas: dari DB hierarchy (supervisor_id) yang berjenjang. Fallback: unit sendiri.
     *
     * @return int[]
     */
    private function resolveSubordinateIds($authUser): array
    {
        if (!$authUser) {
            return [];
        }

        // 1. Jika Super Admin murni atau Pimpinan Rektorat: seluruh civitas
        if ($this->isPureAdminOrRektorat($authUser)) {
            return User::where('is_active', true)->pluck('id')->toArray();
        }

        // 2. Prioritas utama: gunakan DB hierarchy (recursive)
        $dbIds = $authUser->getSubordinateIdsFromDb();
        if ($dbIds !== null && count($dbIds) > 0) {
            return $dbIds;
        }

        // 3. Fallback jika pimpinan unit belum di-set di DB
        if ($authUser->isPimpinanUnit()) {
            $unit = trim($authUser->unit ?? '');
            return User::where('is_active', true)
                ->where(function ($q) use ($authUser, $unit) {
                    $q->where('id', $authUser->id);
                    if (!empty($unit) && $unit !== '-') {
                        $q->orWhere('unit', $unit);
                    }
                })
                ->pluck('id')
                ->toArray();
        }

        // 4. Jika Staff Biasa: hanya diri sendiri
        return [$authUser->id];
    }
}
