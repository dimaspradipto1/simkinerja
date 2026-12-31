<?php

namespace App\Http\Controllers;

use App\Models\JenisKepanitiaan;
use App\Models\Kepanitiaan;
use App\Models\KepanitiaanPresensi;
use App\Models\KepanitiaanSesiAbsensi;
use App\Models\Lpj;
use App\Models\LpjTemplate;
use App\Models\PeriodeAkademik;
use App\Models\SkKepanitiaan;
use App\Models\User;
use App\Services\SkParserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KepanitiaanWorkspaceController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        session(['active_module' => 'kepanitiaan']);

        $isAdmin = $user->isAdmin() || $user->isSuperAdmin();
        $isRektorat = $user->isPimpinanRektorat();

        $allKepanitiaans = Kepanitiaan::with(['jenisKepanitiaan', 'skKepanitiaan', 'periodeAkademik', 'sesiAbsensis', 'lpjs'])
            ->orderByDesc('id')
            ->get();

        // Filter: Admin & Pimpinan Rektorat lihat semua; selain itu hanya kepanitiaan tempat ia terdaftar di SK / pembuat
        if ($isAdmin || $isRektorat) {
            $kepanitiaans = $allKepanitiaans;
        } else {
            $kepanitiaans = $allKepanitiaans->filter(function (Kepanitiaan $kp) use ($user) {
                return $kp->resolveUserRoleTier($user) !== 'none';
            })->values();
        }

        $jenisKepanitiaans = JenisKepanitiaan::where('is_active', true)->orderBy('urutan')->orderBy('nama')->get();
        $periodeAkademiks = PeriodeAkademik::getAllOrdered();
        $activePeriode = $periodeAkademiks->firstWhere('is_active', true) ?? $periodeAkademiks->first();
        $skList = $isAdmin ? SkKepanitiaan::orderByDesc('id')->get(['id', 'nama_kepanitiaan', 'nomor_sk', 'tahun_akademik', 'total_anggota']) : collect();

        return view('pages.kepanitiaan.workspace-index', compact(
            'user',
            'isAdmin',
            'kepanitiaans',
            'jenisKepanitiaans',
            'periodeAkademiks',
            'activePeriode',
            'skList'
        ));
    }

    public function store(Request $request, SkParserService $parserService)
    {
        $user = Auth::user();
        if (!$user || !($user->isAdmin() || $user->isSuperAdmin())) {
            abort(403, 'Hanya Admin/Superadmin yang dapat membuat kepanitiaan baru.');
        }

        $validated = $request->validate([
            'jenis_kepanitiaan_id' => ['required', 'integer', 'exists:jenis_kepanitiaans,id'],
            'periode_akademik_id' => ['nullable', 'integer', 'exists:periode_akademiks,id'],
            'tingkat_kepanitiaan' => ['required', 'string', 'max:50'],
            'unit_pelaksana' => ['nullable', 'string', 'max:150'],
            'nama_custom' => ['nullable', 'string', 'max:255'],
            'estimasi_tanggal_mulai' => ['nullable', 'date'],
            'estimasi_tanggal_selesai' => ['nullable', 'date'],
            'sk_kepanitiaan_id' => ['nullable', 'integer', 'exists:sk_kepanitiaans,id'],
            'file_sk' => ['nullable', 'file', 'mimes:pdf', 'max:30720'],
            'nomor_sk' => ['nullable', 'string', 'max:255'],
        ]);

        $jenis = JenisKepanitiaan::findOrFail($validated['jenis_kepanitiaan_id']);
        $periode = !empty($validated['periode_akademik_id'])
            ? PeriodeAkademik::find($validated['periode_akademik_id'])
            : (PeriodeAkademik::where('is_active', true)->first() ?? PeriodeAkademik::orderByDesc('id')->first());

        $periodeText = $periode ? ($periode->formatted_ta ?? $periode->nama_periode) : ('Tahun ' . date('Y'));
        $unitText = trim((string) ($validated['unit_pelaksana'] ?? ''));

        if (!empty(trim((string) ($validated['nama_custom'] ?? '')))) {
            $namaFinal = trim($validated['nama_custom']);
        } else {
            $namaFinal = $jenis->nama;
            if ($unitText !== '' && strcasecmp($unitText, 'Universitas') !== 0) {
                $namaFinal .= ' ' . $unitText;
            }
            $namaFinal .= ' (' . $periodeText . ')';
        }

        $skId = $validated['sk_kepanitiaan_id'] ?? null;

        // Jika admin langsung unggah file SK PDF saat membuat kepanitiaan
        if ($request->hasFile('file_sk')) {
            $storedPath = $request->file('file_sk')->store('sk_kepanitiaan', 'public');
            $parseResult = $parserService->parsePdf(storage_path('app/public/' . $storedPath));
            $members = $parseResult['members'] ?? [];

            $sk = SkKepanitiaan::create([
                'nama_kepanitiaan' => $namaFinal,
                'nomor_sk' => trim((string) ($validated['nomor_sk'] ?? ($parseResult['nomor_sk'] ?? ''))),
                'tahun_akademik' => $periodeText,
                'tanggal_sk' => $parseResult['tanggal_sk'] ?? now()->toDateString(),
                'file_sk' => $storedPath,
                'hasil_ekstraksi' => $members,
                'total_anggota' => count($members),
                'total_matched' => 0,
                'status' => 'Aktif',
                'user_id' => $user->id,
            ]);

            $matched = 0;
            foreach ($members as $item) {
                if (!empty($item['matched']) && !empty($item['user_id'])) {
                    $memberUser = User::find($item['user_id']);
                    if ($memberUser) {
                        $memberUser->addJabatanKepanitiaan($namaFinal, $item['posisi'] ?? 'Anggota');
                        $matched++;
                    }
                }
            }
            $sk->update(['total_matched' => $matched]);
            $skId = $sk->id;
        }

        $kepanitiaan = Kepanitiaan::create([
            'user_id' => $user->id,
            'periode_akademik_id' => $periode?->id,
            'jenis_kepanitiaan_id' => $jenis->id,
            'sk_kepanitiaan_id' => $skId,
            'tingkat_kepanitiaan' => $validated['tingkat_kepanitiaan'],
            'unit_pelaksana' => $unitText !== '' ? $unitText : $validated['tingkat_kepanitiaan'],
            'kategori' => 'Kepanitiaan',
            'uraian_tugas' => $namaFinal,
            'estimasi_tanggal_mulai' => $validated['estimasi_tanggal_mulai'] ?? now()->toDateString(),
            'estimasi_tanggal_selesai' => $validated['estimasi_tanggal_selesai'] ?? now()->addMonths(2)->toDateString(),
            'status' => 'Proses',
        ]);

        return redirect()->route('kepanitiaan.workspace.show', $kepanitiaan->id)
            ->with('success', 'Workspace Kepanitiaan "' . $namaFinal . '" berhasil dibuat.');
    }

    public function show(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        session(['active_module' => 'kepanitiaan']);

        $kepanitiaan = Kepanitiaan::with([
            'jenisKepanitiaan',
            'skKepanitiaan',
            'periodeAkademik',
            'sesiAbsensis' => fn ($q) => $q->withCount('presensis')->orderByDesc('tanggal')->orderByDesc('id'),
            'lpjs' => fn ($q) => $q->with(['user', 'validator'])->latest(),
        ])->findOrFail($id);

        $roleTier = $kepanitiaan->resolveUserRoleTier($user);
        if ($roleTier === 'none') {
            abort(403, 'Anda tidak terdaftar pada SK kepanitiaan ini.');
        }

        $isAdmin = $user->isAdmin() || $user->isSuperAdmin();
        $userPosition = $kepanitiaan->getUserSkPosition($user) ?: ($isAdmin ? 'Administrator Sistem' : 'Peserta');
        $canManageSessions = $kepanitiaan->canManageSessions($user);
        $canUploadLpj = $kepanitiaan->canUploadLpj($user);
        $canValidateLpj = $kepanitiaan->canValidateLpj($user);
        $canViewFullRecap = $kepanitiaan->canViewFullRecap($user);

        // Semua anggota wajib hadir dari SK
        $skMembers = $kepanitiaan->sk_members;
        $sessionIds = $kepanitiaan->sesiAbsensis->pluck('id');
        $totalSessions = $sessionIds->count();

        $allPresensis = $sessionIds->isNotEmpty()
            ? KepanitiaanPresensi::with('user')
                ->whereIn('kepanitiaan_sesi_absensi_id', $sessionIds)
                ->get()
            : collect();

        $userPresensiMap = $allPresensis
            ->where('user_id', $user->id)
            ->keyBy('kepanitiaan_sesi_absensi_id');

        // Rekap Kehadiran Wajib Barcode untuk semua personel di SK
        $rekapAnggota = $skMembers->map(function ($member) use ($allPresensis, $totalSessions) {
            $uid = $member['user_id'] ?? null;
            $memberPresensis = $uid ? $allPresensis->where('user_id', $uid) : collect();

            $hadir = $memberPresensis->filter(fn ($p) => ($p->hadir_datang === 'Hadir' || $p->hadir_pulang === 'Hadir') && empty($p->status_izin))->count();
            $izinSakit = $memberPresensis->filter(fn ($p) => in_array(strtolower((string) $p->hadir_datang), ['izin', 'sakit'], true) || !empty($p->status_izin))->count();
            $belumAbsen = max(0, $totalSessions - $hadir - $izinSakit);
            $persen = $totalSessions > 0 ? round(($hadir / $totalSessions) * 100) : 0;

            return [
                'nama' => $member['nama'] ?? '-',
                'posisi' => $member['posisi'] ?? 'Anggota',
                'user_id' => $uid,
                'matched' => !empty($uid),
                'hadir' => $hadir,
                'izin_sakit' => $izinSakit,
                'belum_absen' => $belumAbsen,
                'persen' => $persen,
            ];
        });

        $skList = $isAdmin ? SkKepanitiaan::orderByDesc('id')->get(['id', 'nama_kepanitiaan', 'nomor_sk', 'tahun_akademik', 'total_anggota']) : collect();
        $lpjTemplate = LpjTemplate::latest()->first();
        $activeTab = $request->query('tab', 'sk');
        if (!in_array($activeTab, ['sk', 'absensi', 'rekap', 'lpj'], true)) {
            $activeTab = 'sk';
        }

        return view('pages.kepanitiaan.workspace-show', compact(
            'user',
            'isAdmin',
            'kepanitiaan',
            'roleTier',
            'userPosition',
            'canManageSessions',
            'canUploadLpj',
            'canValidateLpj',
            'canViewFullRecap',
            'skMembers',
            'totalSessions',
            'userPresensiMap',
            'rekapAnggota',
            'skList',
            'lpjTemplate',
            'activeTab'
        ));
    }

    public function attachSk(Request $request, $id, SkParserService $parserService)
    {
        $user = Auth::user();
        if (!$user || !($user->isAdmin() || $user->isSuperAdmin())) {
            abort(403, 'Hanya Admin/Superadmin yang dapat menghubungkan SK.');
        }

        $kepanitiaan = Kepanitiaan::findOrFail($id);

        $request->validate([
            'sk_kepanitiaan_id' => ['nullable', 'integer', 'exists:sk_kepanitiaans,id'],
            'file_sk' => ['nullable', 'file', 'mimes:pdf', 'max:30720'],
            'nomor_sk' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->hasFile('file_sk')) {
            $storedPath = $request->file('file_sk')->store('sk_kepanitiaan', 'public');
            $parseResult = $parserService->parsePdf(storage_path('app/public/' . $storedPath));
            $members = $parseResult['members'] ?? [];

            $sk = SkKepanitiaan::create([
                'nama_kepanitiaan' => $kepanitiaan->uraian_tugas,
                'nomor_sk' => trim((string) ($request->input('nomor_sk') ?: ($parseResult['nomor_sk'] ?? ''))),
                'tahun_akademik' => optional($kepanitiaan->periodeAkademik)->nama_periode ?? (date('Y') . '/' . (date('Y') + 1)),
                'tanggal_sk' => $parseResult['tanggal_sk'] ?? now()->toDateString(),
                'file_sk' => $storedPath,
                'hasil_ekstraksi' => $members,
                'total_anggota' => count($members),
                'total_matched' => 0,
                'status' => 'Aktif',
                'user_id' => $user->id,
            ]);

            $matched = 0;
            foreach ($members as $item) {
                if (!empty($item['matched']) && !empty($item['user_id'])) {
                    $memberUser = User::find($item['user_id']);
                    if ($memberUser) {
                        $memberUser->addJabatanKepanitiaan($kepanitiaan->uraian_tugas, $item['posisi'] ?? 'Anggota');
                        $matched++;
                    }
                }
            }
            $sk->update(['total_matched' => $matched]);
            $kepanitiaan->update(['sk_kepanitiaan_id' => $sk->id]);

            return redirect()->route('kepanitiaan.workspace.show', ['id' => $kepanitiaan->id, 'tab' => 'sk'])
                ->with('success', "SK berhasil diunggah & diproses ({$sk->total_anggota} personel terdeteksi, {$matched} terhubung ke akun).");
        }

        if ($request->filled('sk_kepanitiaan_id')) {
            $kepanitiaan->update(['sk_kepanitiaan_id' => (int) $request->input('sk_kepanitiaan_id')]);
            return redirect()->route('kepanitiaan.workspace.show', ['id' => $kepanitiaan->id, 'tab' => 'sk'])
                ->with('success', 'SK Kepanitiaan berhasil dihubungkan ke workspace ini.');
        }

        return back()->with('error', 'Pilih SK yang sudah ada atau unggah berkas PDF SK baru.');
    }

    public function storeSession(Request $request, $id)
    {
        $user = Auth::user();
        $kepanitiaan = Kepanitiaan::with('skKepanitiaan')->findOrFail($id);

        if (!$kepanitiaan->canManageSessions($user)) {
            abort(403, 'Hanya Admin, Ketua, Wakil Ketua, atau Sekretaris Panitia yang dapat membuat sesi absensi.');
        }

        $validated = $request->validate([
            'nama_sesi' => ['required', 'string', 'max:255'],
            'jenis_absen' => ['required', 'in:rapat,datang_pulang'],
            'tanggal' => ['required', 'date'],
            'waktu_mulai_datang' => ['nullable', 'string', 'max:10'],
            'waktu_selesai_datang' => ['nullable', 'string', 'max:10'],
            'waktu_mulai_pulang' => ['nullable', 'string', 'max:10'],
            'waktu_selesai_pulang' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $sesi = KepanitiaanSesiAbsensi::create([
            'kepanitiaan_id' => $kepanitiaan->id,
            'periode_akademik_id' => $kepanitiaan->periode_akademik_id,
            'nama_sesi' => trim($validated['nama_sesi']),
            'jenis_absen' => $validated['jenis_absen'],
            'tanggal' => $validated['tanggal'],
            'waktu_mulai_datang' => $validated['waktu_mulai_datang'] ?? '08:00',
            'waktu_selesai_datang' => $validated['waktu_selesai_datang'] ?? '10:00',
            'waktu_mulai_pulang' => $validated['jenis_absen'] === 'datang_pulang' ? ($validated['waktu_mulai_pulang'] ?? '15:00') : null,
            'waktu_selesai_pulang' => $validated['jenis_absen'] === 'datang_pulang' ? ($validated['waktu_selesai_pulang'] ?? '17:00') : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->input('redirect_action') === 'qr') {
            return redirect()->route('presensi.sesi.qr-display', $sesi->id);
        }

        return redirect()->route('kepanitiaan.workspace.show', ['id' => $kepanitiaan->id, 'tab' => 'absensi'])
            ->with('success', 'Sesi absensi "' . $sesi->nama_sesi . '" berhasil dibuat. Semua personel SK wajib melakukan scan barcode.');
    }

    public function toggleSession(Request $request, $id, $sesiId)
    {
        $user = Auth::user();
        $kepanitiaan = Kepanitiaan::with('skKepanitiaan')->findOrFail($id);

        if (!$kepanitiaan->canManageSessions($user)) {
            abort(403, 'Anda tidak memiliki izin mengubah status sesi ini.');
        }

        $sesi = KepanitiaanSesiAbsensi::where('kepanitiaan_id', $kepanitiaan->id)->findOrFail($sesiId);
        $sesi->update(['is_active' => !$sesi->is_active]);

        return redirect()->route('kepanitiaan.workspace.show', ['id' => $kepanitiaan->id, 'tab' => 'absensi'])
            ->with('success', 'Status sesi "' . $sesi->nama_sesi . '" diubah menjadi ' . ($sesi->is_active ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function storeLpj(Request $request, $id)
    {
        $user = Auth::user();
        $kepanitiaan = Kepanitiaan::with('skKepanitiaan')->findOrFail($id);

        if (!$kepanitiaan->canUploadLpj($user)) {
            abort(403, 'Hanya Admin, Ketua, Sekretaris, atau Bendahara/Koordinator yang dapat mengunggah LPJ.');
        }

        $validated = $request->validate([
            'nama_lpj' => ['required', 'string', 'max:255'],
            'tanggal_kegiatan' => ['required', 'date'],
            'keterangan' => ['nullable', 'string'],
            'file_lpj' => ['nullable', 'file', 'mimes:pdf,doc,docx,zip', 'max:20480'],
            'link_lpj' => ['nullable', 'url', 'max:500'],
        ]);

        if (!$request->hasFile('file_lpj') && empty($validated['link_lpj'])) {
            return redirect()->route('kepanitiaan.workspace.show', ['id' => $kepanitiaan->id, 'tab' => 'lpj'])
                ->with('error', 'Unggah berkas LPJ (PDF/DOCX) atau sertakan tautan Google Drive.');
        }

        $filePath = null;
        if ($request->hasFile('file_lpj')) {
            $filePath = $request->file('file_lpj')->store('lpj', 'public');
        }

        Lpj::create([
            'user_id' => $user->id,
            'kepanitiaan_id' => $kepanitiaan->id,
            'nama_lpj' => trim($validated['nama_lpj']),
            'nama_kepanitiaan' => $kepanitiaan->uraian_tugas,
            'tanggal_kegiatan' => $validated['tanggal_kegiatan'],
            'keterangan' => $validated['keterangan'] ?? null,
            'file_lpj' => $filePath,
            'link_lpj' => $validated['link_lpj'] ?? null,
            'status_validasi' => 'Menunggu Validasi',
        ]);

        return redirect()->route('kepanitiaan.workspace.show', ['id' => $kepanitiaan->id, 'tab' => 'lpj'])
            ->with('success', 'Dokumen LPJ berhasil dikumpulkan dan menunggu validasi.');
    }

    public function validateLpj(Request $request, $id, $lpjId)
    {
        $user = Auth::user();
        $kepanitiaan = Kepanitiaan::with('skKepanitiaan')->findOrFail($id);

        if (!$kepanitiaan->canValidateLpj($user)) {
            abort(403, 'Anda tidak memiliki hak validasi LPJ.');
        }

        $validated = $request->validate([
            'status_validasi' => ['required', 'in:Disetujui,Revisi'],
            'catatan_validasi' => ['nullable', 'string', 'max:1000'],
        ]);

        $lpj = Lpj::where('kepanitiaan_id', $kepanitiaan->id)->findOrFail($lpjId);
        $lpj->update([
            'status_validasi' => $validated['status_validasi'],
            'catatan_validasi' => $validated['catatan_validasi'] ?? null,
            'validated_by' => $user->id,
            'validated_at' => now(),
        ]);

        if ($validated['status_validasi'] === 'Disetujui') {
            $kepanitiaan->update(['status' => 'Selesai']);
        }

        return redirect()->route('kepanitiaan.workspace.show', ['id' => $kepanitiaan->id, 'tab' => 'lpj'])
            ->with('success', 'LPJ "' . $lpj->nama_lpj . '" ditandai sebagai ' . $validated['status_validasi'] . '.');
    }
}
