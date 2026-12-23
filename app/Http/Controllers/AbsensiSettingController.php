<?php

namespace App\Http\Controllers;

use App\Models\AbsensiSetting;
use App\Models\Kepanitiaan;
use App\Models\KepanitiaanSesiAbsensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RealRashid\SweetAlert\Facades\Alert;

class AbsensiSettingController extends Controller
{
    /**
     * Ensure only authorized administrators or leadership can access.
     */
    private function checkAdmin()
    {
        $authUser = Auth::user();
        if (!$authUser || (!$authUser->isAdmin() && !$authUser->isSuperAdmin() && !$authUser->isPimpinanRektorat() && !$authUser->isPimpinanUnit())) {
            abort(403, 'Unauthorized action. Hanya Admin atau Pimpinan yang dapat mengelola status sesi absensi.');
        }
    }

    /**
     * Display a listing of attendance session statuses dynamically linked to Kepanitiaan.
     */
    public function index()
    {
        $this->checkAdmin();
        KepanitiaanSesiAbsensi::deleteWithoutKepanitiaan();

        $kepanitiaans = Kepanitiaan::with(['sesiAbsensis' => function ($q) {
            $q->withCount('presensis')
              ->orderBy('is_active', 'desc')
              ->orderBy('tanggal', 'asc')
              ->orderBy('id', 'asc');
        }])
        ->whereHas('sesiAbsensis')
        ->orderBy('id', 'desc')
        ->get();

        $allKepanitiaans = Kepanitiaan::orderBy('id', 'desc')->get(['id', 'uraian_tugas', 'estimasi_tanggal_mulai']);

        [$activeCount, $totalCount] = $this->sessionCounts();
        $closedCount = $totalCount - $activeCount;

        return view('pages.pengaturan-absensi.index', compact('kepanitiaans', 'allKepanitiaans', 'activeCount', 'totalCount', 'closedCount'));
    }

    /**
     * Tampilkan seluruh sesi absensi yang sedang aktif (is_active = true),
     * diurutkan dari yang terbaru hingga yang lama.
     */
    public function activeSessions()
    {
        $this->checkAdmin();
        KepanitiaanSesiAbsensi::deleteWithoutKepanitiaan();

        $activeSessions = KepanitiaanSesiAbsensi::with(['kepanitiaan', 'presensis', 'periodeAkademik'])
            ->where('is_active', true)
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('pages.pengaturan-absensi.active', compact('activeSessions'));
    }

    /**
     * Tampilkan halaman khusus Buat Sesi Absensi Kepanitiaan Custom.
     */
    public function create()
    {
        $this->checkAdmin();
        $allKepanitiaans = Kepanitiaan::orderBy('id', 'desc')->get(['id', 'uraian_tugas', 'estimasi_tanggal_mulai']);
        $periodeAkademiks = \App\Models\PeriodeAkademik::getAllOrdered();
        $activePeriode = $periodeAkademiks->firstWhere('is_active', true) ?? $periodeAkademiks->first();

        return view('pages.pengaturan-absensi.create', compact('allKepanitiaans', 'periodeAkademiks', 'activePeriode'));
    }

    /**
     * Simpan Sesi Absensi Kepanitiaan Custom dari halaman Create.
     */
    public function store(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'kepanitiaan_id' => ['required', 'integer', 'exists:kegiatans,id'],
            'nama_sesi' => ['required', 'string', 'max:255'],
            'jenis_absen' => ['required', 'in:datang_pulang,datang,pulang,rapat'],
            'tanggal' => ['required', 'date'],
            'tipe_periode' => ['nullable', 'in:otomatis,akademik,kalender'],
            'periode_akademik_id' => ['nullable', 'integer', 'exists:periode_akademiks,id'],
            'tahun_kalender' => ['nullable', 'integer', 'min:2020', 'max:2040'],
            'waktu_mulai_datang' => ['nullable', 'string', 'max:10'],
            'waktu_selesai_datang' => ['nullable', 'string', 'max:10'],
            'waktu_mulai_pulang' => ['nullable', 'string', 'max:10'],
            'waktu_selesai_pulang' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Penentuan periode otomatis (meringkas langkah pengguna)
        $tipePeriode = $validated['tipe_periode'] ?? 'otomatis';
        $periodeAkademikId = null;
        $tahunKalender = null;

        if ($tipePeriode === 'kalender') {
            $tahunKalender = !empty($validated['tahun_kalender'])
                ? (int) $validated['tahun_kalender']
                : (int) \Carbon\Carbon::parse($validated['tanggal'])->format('Y');
        } elseif ($tipePeriode === 'akademik' && !empty($validated['periode_akademik_id'])) {
            $periodeAkademikId = (int) $validated['periode_akademik_id'];
        } else {
            // Default otomatis: gunakan Periode Akademik yang sedang aktif
            $activePeriode = \App\Models\PeriodeAkademik::where('is_active', true)->first()
                ?? \App\Models\PeriodeAkademik::orderByDesc('id')->first();
            $periodeAkademikId = $activePeriode?->id;
            $tahunKalender = (int) \Carbon\Carbon::parse($validated['tanggal'])->format('Y');
        }

        $createData = [
            'kepanitiaan_id' => $validated['kepanitiaan_id'],
            'nama_sesi' => trim($validated['nama_sesi']),
            'jenis_absen' => $validated['jenis_absen'],
            'tanggal' => $validated['tanggal'],
            'waktu_mulai_datang' => $validated['waktu_mulai_datang'] ?? null,
            'waktu_selesai_datang' => $validated['waktu_selesai_datang'] ?? null,
            'waktu_mulai_pulang' => $validated['waktu_mulai_pulang'] ?? null,
            'waktu_selesai_pulang' => $validated['waktu_selesai_pulang'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'token' => \Illuminate\Support\Str::random(24),
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('kepanitiaan_sesi_absensis', 'periode_akademik_id')) {
            $createData['periode_akademik_id'] = $periodeAkademikId;
            $createData['tahun_kalender'] = $tahunKalender;
        }

        $sesi = KepanitiaanSesiAbsensi::create($createData);

        Alert::success('Berhasil', 'Sesi absensi "' . $sesi->nama_sesi . '" berhasil dibuat dan siap digunakan untuk scan barcode.');

        if ($request->boolean('open_qr_after')) {
            return redirect()->route('presensi.sesi.qr-display', $sesi->id);
        }

        return redirect()->route('pengaturan-absensi.index');
    }

    /**
     * Tambah nama kegiatan kepanitiaan baru secara cepat (AJAX) dari dropdown Buat Sesi Absensi.
     */
    public function storeQuickKepanitiaan(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'uraian_tugas' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $activePeriode = \App\Models\PeriodeAkademik::where('is_active', true)->first()
            ?? \App\Models\PeriodeAkademik::orderByDesc('id')->first();

        $kepanitiaan = Kepanitiaan::create([
            'user_id' => Auth::id(),
            'periode_akademik_id' => $activePeriode?->id,
            'kategori' => 'Kepanitiaan',
            'uraian_tugas' => trim($validated['uraian_tugas']),
            'estimasi_tanggal_mulai' => now()->toDateString(),
            'estimasi_tanggal_selesai' => now()->addDays(7)->toDateString(),
            'status' => 'Proses',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kegiatan kepanitiaan "' . $kepanitiaan->uraian_tugas . '" berhasil ditambahkan.',
            'data' => [
                'id' => $kepanitiaan->id,
                'uraian_tugas' => $kepanitiaan->uraian_tugas,
            ],
        ]);
    }

    /**
     * Hapus pilihan kegiatan kepanitiaan secara manual (AJAX) dari dropdown Buat Sesi Absensi.
     */
    public function destroyQuickKepanitiaan($id)
    {
        $this->checkAdmin();

        $kepanitiaan = Kepanitiaan::with('sesiAbsensis')->findOrFail($id);
        $nama = $kepanitiaan->uraian_tugas;

        // Hapus sesi absensi terkait secara bersih melalui model event
        foreach ($kepanitiaan->sesiAbsensis as $sesi) {
            $sesi->delete();
        }
        $kepanitiaan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kegiatan kepanitiaan "' . $nama . '" berhasil dihapus.',
        ]);
    }

    /**
     * Toggle the active status of an attendance session.
     */
    public function toggle(Request $request, $slug)
    {
        $this->checkAdmin();
        KepanitiaanSesiAbsensi::deleteWithoutKepanitiaan();

        $session = null;
        if (is_numeric($slug)) {
            $session = KepanitiaanSesiAbsensi::find((int) $slug);
        }
        if (!$session) {
            $session = KepanitiaanSesiAbsensi::where('legacy_slug', $slug)
                ->orWhere('token', $slug)
                ->first();
        }
        if (!$session && str_starts_with($slug, 'sesi-')) {
            $id = (int) str_replace('sesi-', '', $slug);
            $session = KepanitiaanSesiAbsensi::find($id);
        }

        if ($session) {
            $session->is_active = !$session->is_active;
            $session->save();

            // Sync legacy status if legacy_slug exists
            if (!empty($session->legacy_slug)) {
                AbsensiSetting::setStatus($session->legacy_slug, $session->is_active);
            }

            $statusText = $session->is_active ? 'Aktif (Tampil di Sidebar)' : 'Nonaktif (Tutup)';
            $message = "Status sesi \"{$session->nama_sesi}\" berhasil diubah menjadi {$statusText}.";

            [$activeCount, $totalCount] = $this->sessionCounts();
            $closedCount = $totalCount - $activeCount;

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'is_active' => $session->is_active,
                    'status_text' => $statusText,
                    'message' => $message,
                    'active_count' => $activeCount,
                    'closed_count' => $closedCount,
                    'total_count' => $totalCount,
                ]);
            }

            Alert::success('Berhasil', $message);
            return redirect()->back();
        }

        // Fallback to legacy AbsensiSetting::toggle
        $setting = AbsensiSetting::toggle($slug);

        $statusText = $setting->is_active ? 'Aktif (Tampil di Sidebar)' : 'Nonaktif (Tutup)';
        $message = "Status {$setting->nama} berhasil diubah menjadi {$statusText}.";

        [$activeCount, $totalCount] = $this->sessionCounts();
        $closedCount = $totalCount - $activeCount;

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $setting->is_active,
                'status_text' => $statusText,
                'message' => $message,
                'active_count' => $activeCount,
                'closed_count' => $closedCount,
                'total_count' => $totalCount,
            ]);
        }

        Alert::success('Berhasil', $message);
        return redirect()->back();
    }

    private function sessionCounts(): array
    {
        $sessions = KepanitiaanSesiAbsensi::whereHas('kepanitiaan', function ($query) {
            $query->where('kategori', 'Kepanitiaan');
        });

        $total = (clone $sessions)->count();
        $active = (clone $sessions)->where('is_active', true)->count();

        return [$active, $total];
    }
}
