<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\PeriodeAkademik;
use App\Models\PermintaanLayanan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;

class PermintaanLayananController extends Controller
{
    public function index(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $isAdmin = $authUser->isAdmin() || $authUser->isSuperAdmin();

        // Permintaan masuk yang ditujukan kepada user login (atau semua jika Admin memilih filter semua)
        $incomingQuery = PermintaanLayanan::with(['requester:id,name,unit,jabatan', 'targetUser:id,name,unit,jabatan', 'kegiatan:id,status,durasi_detik'])
            ->orderByRaw("CASE status WHEN 'Menunggu' THEN 1 WHEN 'Diproses' THEN 2 WHEN 'Selesai' THEN 3 ELSE 4 END ASC")
            ->orderByDesc('created_at');

        if (!$isAdmin || $request->query('scope') !== 'all') {
            $incomingQuery->where('target_user_id', $authUser->id);
        }

        $incomingRequests = $incomingQuery->get();

        // Permintaan yang diajukan oleh user login
        $myRequests = PermintaanLayanan::with(['targetUser:id,name,unit,jabatan', 'kegiatan:id,status,durasi_detik'])
            ->where('requester_id', $authUser->id)
            ->orderByDesc('created_at')
            ->get();

        // Daftar staf aktif (prioritaskan staf Troubleshooting / Jaringan / LPTI / Support di atas)
        $allActiveUsers = User::where('is_active', true)
            ->where('id', '!=', $authUser->id)
            ->orderBy('name')
            ->get(['id', 'name', 'unit', 'jabatan']);

        $isSupportFn = function ($u): bool {
            $hay = mb_strtolower(($u->jabatan ?? '') . ' ' . ($u->unit ?? ''));
            return str_contains($hay, 'troubleshoot')
                || str_contains($hay, 'jaringan')
                || str_contains($hay, 'infrastruktur')
                || str_contains($hay, 'help')
                || str_contains($hay, 'support')
                || str_contains($hay, 'lpti')
                || str_contains($hay, 'teknik informasi');
        };

        $supportUsers = $allActiveUsers->filter($isSupportFn)->values();
        $otherUsers = $allActiveUsers->reject($isSupportFn)->values();

        // Auto-mapping rekomendasi petugas default per kategori layanan
        $defaultTargetByKategori = [
            'Troubleshooting & Perangkat' => $supportUsers->first(fn ($u) => str_contains(mb_strtolower($u->jabatan ?? ''), 'troubleshoot') || str_contains(mb_strtolower($u->jabatan ?? ''), 'help'))?->id,
            'Infrastruktur & Jaringan' => $supportUsers->first(fn ($u) => str_contains(mb_strtolower($u->jabatan ?? ''), 'jaringan') || str_contains(mb_strtolower($u->jabatan ?? ''), 'infrastruktur'))?->id,
            'Layanan Aplikasi & Sistem' => $supportUsers->first(fn ($u) => str_contains(mb_strtolower($u->jabatan ?? ''), 'programmer') || str_contains(mb_strtolower($u->jabatan ?? ''), 'sistem'))?->id,
            'Layanan Support Lainnya' => null,
        ];

        $pendingIncomingCount = $incomingRequests->whereIn('status', ['Menunggu', 'Diproses'])->count();
        $defaultTab = $request->query('tab') ?: ($pendingIncomingCount > 0 ? 'masuk' : 'saya');

        return view('pages.permintaan-layanan.index', compact(
            'authUser',
            'isAdmin',
            'incomingRequests',
            'myRequests',
            'supportUsers',
            'otherUsers',
            'defaultTargetByKategori',
            'pendingIncomingCount',
            'defaultTab'
        ));
    }

    public function store(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'kategori_layanan' => ['required', 'string', 'max:80'],
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
            'judul' => ['required', 'string', 'max:255'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'prioritas' => ['required', 'in:Normal,Tinggi,Mendesak'],
        ]);

        if ((int) $validated['target_user_id'] === (int) $authUser->id) {
            Alert::warning('Tidak Valid', 'Anda tidak dapat mengirim permintaan layanan ke diri sendiri.')
                ->toToast()->autoClose(3500);
            return back()->withInput();
        }

        $targetUser = User::findOrFail($validated['target_user_id']);
        $activePeriode = PeriodeAkademik::getActive() ?: PeriodeAkademik::first();
        $today = now()->format('Y-m-d');
        $hariMap = [
            'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu',
        ];
        $hari = $hariMap[now()->format('l')] ?? null;

        DB::transaction(function () use ($validated, $authUser, $targetUser, $activePeriode, $today, $hari) {
            $kode = PermintaanLayanan::generateKodeTiket();
            $unitPemohon = trim((string) ($authUser->unit ?: 'Universitas Ibnu Sina'));
            $lokasiPart = !empty($validated['lokasi']) ? ' | Lokasi: ' . trim($validated['lokasi']) : '';

            // Otomatis buatkan tugas Rutinitas pada akun Staf Support tujuan (bukan di akun pemohon!)
            $kegiatan = Kegiatan::create([
                'user_id' => $targetUser->id,
                'periode_akademik_id' => $activePeriode?->id,
                'kategori' => 'Rutinitas',
                'source_type' => 'layanan:' . $kode,
                'uraian_tugas' => "[{$validated['kategori_layanan']}] " . trim($validated['judul']) . " (Pemohon: {$authUser->name} - {$unitPemohon}{$lokasiPart})",
                'hari' => $hari,
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
                'estimasi_tanggal_mulai' => $today,
                'estimasi_tanggal_selesai' => $today,
                'status' => 'Belum Dimulai',
                'hasil_kerja' => !empty($validated['deskripsi']) ? 'Keluhan: ' . trim($validated['deskripsi']) : null,
            ]);

            PermintaanLayanan::create([
                'kode_tiket' => $kode,
                'requester_id' => $authUser->id,
                'requester_unit' => $unitPemohon,
                'target_user_id' => $targetUser->id,
                'kategori_layanan' => $validated['kategori_layanan'],
                'judul' => trim($validated['judul']),
                'deskripsi' => !empty($validated['deskripsi']) ? trim($validated['deskripsi']) : null,
                'lokasi' => !empty($validated['lokasi']) ? trim($validated['lokasi']) : null,
                'prioritas' => $validated['prioritas'],
                'status' => 'Menunggu',
                'kegiatan_id' => $kegiatan->id,
            ]);
        });

        Alert::success('Permintaan Terkirim', "Permintaan layanan berhasil dikirim ke {$targetUser->name} dan otomatis masuk sebagai tugas Rutinitasnya.")
            ->toToast()->autoClose(4000)->timerProgressBar();

        return redirect()->route('permintaan-layanan.index', ['tab' => 'saya']);
    }

    public function start(PermintaanLayanan $permintaanLayanan)
    {
        $authUser = Auth::user();
        if (!$authUser || ((int) $permintaanLayanan->target_user_id !== (int) $authUser->id && !$authUser->isAdmin() && !$authUser->isSuperAdmin())) {
            abort(403, 'Anda tidak berhak memproses permintaan ini.');
        }

        if ($permintaanLayanan->status !== 'Menunggu') {
            return back();
        }

        $now = now();
        $permintaanLayanan->update([
            'status' => 'Diproses',
            'started_at' => $now,
        ]);

        if ($permintaanLayanan->kegiatan) {
            $permintaanLayanan->kegiatan->update([
                'status' => 'Berjalan',
                'tanggal_mulai' => $now->format('Y-m-d'),
                'waktu_mulai' => $now->format('H:i:s'),
                'last_started_at' => $now,
            ]);
        }

        Alert::success('Mulai Ditangani', "Tiket {$permintaanLayanan->kode_tiket} kini berstatus Diproses dan timer kegiatan telah dimulai.")
            ->toToast()->autoClose(3500)->timerProgressBar();

        return redirect()->route('permintaan-layanan.index', ['tab' => 'masuk']);
    }

    public function complete(Request $request, PermintaanLayanan $permintaanLayanan)
    {
        $authUser = Auth::user();
        if (!$authUser || ((int) $permintaanLayanan->target_user_id !== (int) $authUser->id && !$authUser->isAdmin() && !$authUser->isSuperAdmin())) {
            abort(403, 'Anda tidak berhak menyelesaikan permintaan ini.');
        }

        $validated = $request->validate([
            'catatan_penyelesaian' => ['required', 'string', 'max:2000'],
            'durasi_menit' => ['nullable', 'integer', 'min:5', 'max:720'],
        ]);

        $now = now();
        $startedAt = $permintaanLayanan->started_at ?: $now->copy()->subMinutes(30);

        if (!empty($validated['durasi_menit'])) {
            $durasiDetik = ((int) $validated['durasi_menit']) * 60;
        } else {
            $elapsed = (int) abs($now->diffInSeconds($startedAt));
            // Jika lupa tekan Mulai lebih awal (< 5 menit), gunakan standar minimal 15 menit
            $durasiDetik = $elapsed >= 300 ? $elapsed : 900;
        }

        $permintaanLayanan->update([
            'status' => 'Selesai',
            'catatan_penyelesaian' => trim($validated['catatan_penyelesaian']),
            'started_at' => $permintaanLayanan->started_at ?: $startedAt,
            'completed_at' => $now,
        ]);

        if ($permintaanLayanan->kegiatan) {
            $mulaiStr = $startedAt->format('H:i:s');
            $selesaiStr = Carbon::parse($now->format('Y-m-d') . ' ' . $mulaiStr)->addSeconds($durasiDetik)->format('H:i:s');
            $permintaanLayanan->kegiatan->update([
                'status' => 'Menunggu Validasi',
                'tanggal_mulai' => $startedAt->format('Y-m-d'),
                'tanggal_selesai' => $now->format('Y-m-d'),
                'waktu_mulai' => $mulaiStr,
                'waktu_selesai' => $selesaiStr,
                'durasi_detik' => $durasiDetik,
                'hasil_kerja' => trim($validated['catatan_penyelesaian']),
            ]);
        }

        Alert::success('Layanan Selesai', "Tiket {$permintaanLayanan->kode_tiket} selesai ditangani dan otomatis tercatat sebagai kinerja Rutinitas (Menunggu Validasi atasan).")
            ->toToast()->autoClose(4000)->timerProgressBar();

        return redirect()->route('permintaan-layanan.index', ['tab' => 'masuk']);
    }

    public function cancel(PermintaanLayanan $permintaanLayanan)
    {
        $authUser = Auth::user();
        if (!$authUser || ((int) $permintaanLayanan->requester_id !== (int) $authUser->id && !$authUser->isAdmin() && !$authUser->isSuperAdmin())) {
            abort(403, 'Anda tidak berhak membatalkan permintaan ini.');
        }

        if ($permintaanLayanan->status !== 'Menunggu') {
            Alert::warning('Tidak Dapat Dibatalkan', 'Permintaan yang sudah diproses atau selesai tidak dapat dibatalkan.')
                ->toToast()->autoClose(3500);
            return back();
        }

        $permintaanLayanan->update(['status' => 'Dibatalkan']);
        if ($permintaanLayanan->kegiatan && $permintaanLayanan->kegiatan->status === 'Belum Dimulai') {
            $permintaanLayanan->kegiatan->delete();
        }

        Alert::success('Dibatalkan', "Permintaan {$permintaanLayanan->kode_tiket} telah dibatalkan.")
            ->toToast()->autoClose(3000)->timerProgressBar();

        return redirect()->route('permintaan-layanan.index', ['tab' => 'saya']);
    }
}
