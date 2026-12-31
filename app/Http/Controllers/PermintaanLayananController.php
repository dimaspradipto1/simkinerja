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
use Illuminate\Support\Facades\Storage;
use RealRashid\SweetAlert\Facades\Alert;

class PermintaanLayananController extends Controller
{
    /**
     * Tampilan utama Permintaan Layanan (Tab Panggilan Masuk & Tab Permintaan Saya).
     */
    public function index(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $isAdmin = $authUser->isAdmin() || $authUser->isSuperAdmin();
        $isPimpinanLpti = $this->isPimpinanLpti($authUser);
        $canSeeAllTickets = $isAdmin || $isPimpinanLpti;
        $isLptiStaff = $this->isLptiMember($authUser);

        $incomingTickets = PermintaanLayanan::with(['requester:id,name,unit,jabatan', 'assignee:id,name,unit,jabatan', 'kegiatan:id,status,durasi_detik'])
            ->where('assignee_id', $authUser->id)
            ->orderByRaw("FIELD(status, 'Menunggu', 'Sedang Ditangani', 'Selesai', 'Dibatalkan')")
            ->latest('id')
            ->get();

        $myRequests = PermintaanLayanan::with(['requester:id,name,unit,jabatan', 'assignee:id,name,unit,jabatan', 'kegiatan:id,status,durasi_detik'])
            ->where('requester_id', $authUser->id)
            ->latest('id')
            ->get();

        $allTickets = $canSeeAllTickets
            ? PermintaanLayanan::with(['requester:id,name,unit,jabatan', 'assignee:id,name,unit,jabatan', 'kegiatan:id,status,durasi_detik'])
                ->latest('id')
                ->limit(150)
                ->get()
            : collect();

        $showIncomingTab = $isLptiStaff || $canSeeAllTickets || $incomingTickets->isNotEmpty();

        // Daftar Staf Support: seluruh personel aktif unit LPTI (termasuk jika admin/LPTI sedang login untuk uji coba)
        $supportStaff = User::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'unit', 'jabatan'])
            ->filter(function ($u) {
                $jab = strtoupper(trim((string) ($u->jabatan ?? '')));
                $unit = strtoupper(trim((string) ($u->unit ?? '')));
                if (str_contains($unit, 'PRODI') || str_contains($jab, 'PRODI')) {
                    return false;
                }
                return str_contains($unit, 'LPTI')
                    || str_contains($unit, 'TEKNOLOGI INFORMASI')
                    || str_contains($unit, 'TEKNIK INFORMASI')
                    || str_contains($jab, 'LPTI')
                    || str_contains($jab, 'LEMBAGA PENGEMBANGAN TEKNOLOGI INFORMASI');
            })
            ->values();

        $otherStaff = collect();

        $pendingIncomingCount = $incomingTickets->whereIn('status', ['Menunggu', 'Sedang Ditangani'])->count();
        $defaultTab = $request->query('tab');
        if (!in_array($defaultTab, ['masuk', 'saya', 'semua'], true)) {
            $defaultTab = $pendingIncomingCount > 0 ? 'masuk' : ($canSeeAllTickets ? 'semua' : ($showIncomingTab ? 'masuk' : 'saya'));
        }
        if ($defaultTab === 'semua' && !$canSeeAllTickets) {
            $defaultTab = $showIncomingTab ? 'masuk' : 'saya';
        }
        if ($defaultTab === 'masuk' && !$showIncomingTab) {
            $defaultTab = 'saya';
        }

        return view('pages.permintaan-layanan.index', compact(
            'incomingTickets',
            'myRequests',
            'allTickets',
            'supportStaff',
            'otherStaff',
            'pendingIncomingCount',
            'defaultTab',
            'isAdmin',
            'isPimpinanLpti',
            'canSeeAllTickets',
            'showIncomingTab'
        ));
    }

    /**
     * Live AJAX feed untuk sinkronisasi real-time Kanban & Tabel tanpa refresh halaman (cPanel-safe).
     */
    public function feed(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return response()->json(['changed' => false], 401);
        }

        $isAdmin = $authUser->isAdmin() || $authUser->isSuperAdmin();
        $isPimpinanLpti = $this->isPimpinanLpti($authUser);
        $canSeeAllTickets = $isAdmin || $isPimpinanLpti;
        $isLptiStaff = $this->isLptiMember($authUser);

        $incomingTickets = PermintaanLayanan::with(['requester:id,name,unit,jabatan', 'assignee:id,name,unit,jabatan'])
            ->where('assignee_id', $authUser->id)
            ->where('status', '!=', 'Dibatalkan')
            ->orderByRaw("FIELD(status, 'Menunggu', 'Sedang Ditangani', 'Selesai')")
            ->latest('id')
            ->get();

        $myRequests = PermintaanLayanan::with(['requester:id,name,unit,jabatan', 'assignee:id,name,unit,jabatan'])
            ->where('requester_id', $authUser->id)
            ->where('status', '!=', 'Dibatalkan')
            ->latest('id')
            ->get();

        $allTickets = $canSeeAllTickets
            ? PermintaanLayanan::with(['requester:id,name,unit,jabatan', 'assignee:id,name,unit,jabatan'])
                ->where('status', '!=', 'Dibatalkan')
                ->latest('id')
                ->limit(150)
                ->get()
            : collect();

        $showIncomingTab = $isLptiStaff || $canSeeAllTickets || $incomingTickets->isNotEmpty();
        $pendingIncomingCount = $incomingTickets->whereIn('status', ['Menunggu', 'Sedang Ditangani'])->count();

        $sigParts = [];
        foreach ([$incomingTickets, $myRequests, $allTickets] as $col) {
            $sigParts[] = $col->map(fn ($t) => $t->id . ':' . $t->status . ':' . ($t->warna_tiket ?? '') . ':' . ($t->updated_at?->timestamp ?? 0))->implode(',');
        }
        $hash = md5(implode('|', $sigParts));

        if ($request->query('hash') && $request->query('hash') === $hash) {
            return response()->json([
                'changed' => false,
                'hash' => $hash,
                'pending_incoming_count' => $pendingIncomingCount,
            ]);
        }

        $boards = [];
        if ($showIncomingTab) {
            $boards['masuk'] = $incomingTickets->map(fn ($t) => $this->serializeTicket($t))->values()->all();
        }
        $boards['saya'] = $myRequests->map(fn ($t) => $this->serializeTicket($t))->values()->all();
        if ($canSeeAllTickets) {
            $boards['semua'] = $allTickets->map(fn ($t) => $this->serializeTicket($t))->values()->all();
        }

        return response()->json([
            'changed' => true,
            'hash' => $hash,
            'pending_incoming_count' => $pendingIncomingCount,
            'boards' => $boards,
        ]);
    }

    private function serializeTicket(PermintaanLayanan $tk): array
    {
        return [
            'id' => $tk->id,
            'kode_tiket' => $tk->kode_tiket,
            'jenis_layanan' => $tk->jenis_layanan,
            'judul' => $tk->judul,
            'deskripsi_short' => $tk->deskripsi ? \Illuminate\Support\Str::limit($tk->deskripsi, 110) : null,
            'lokasi' => $tk->lokasi,
            'prioritas' => $tk->prioritas,
            'warna_tiket' => $tk->effective_color,
            'status' => $tk->status,
            'catatan_penyelesaian' => $tk->catatan_penyelesaian,
            'lampiran_url' => $tk->lampiran ? route('permintaan-layanan.lampiran', $tk->id) : null,
            'created_short' => $tk->created_at?->translatedFormat('d M, H:i') ?? '',
            'created_full' => $tk->created_at?->translatedFormat('d M Y, H:i') ?? '',
            'requester_name' => $tk->requester->name ?? '-',
            'requester_unit' => $tk->requester->unit ?? '',
            'assignee_name' => $tk->assignee->name ?? '-',
            'assignee_jabatan' => $tk->assignee->jabatan ?: 'LPTI',
        ];
    }

    /**
     * Buat permintaan layanan baru & otomatis catat sebagai tugas Rutinitas staf support tujuan.
     */
    public function store(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'jenis_layanan' => ['required', 'string', 'max:60'],
            'assignee_id' => ['required', 'integer', 'exists:users,id'],
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'prioritas' => ['required', 'in:Normal,Sedang,Tinggi'],
            'warna_tiket' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'assignee_id.required' => 'Pilih staf support tujuan terlebih dahulu.',
            'judul.required' => 'Kendala atau kebutuhan layanan wajib diisi.',
        ]);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('permintaan_layanan', 'public');
        }

        $assignee = User::findOrFail($validated['assignee_id']);
        $activePeriode = PeriodeAkademik::getActive() ?: PeriodeAkademik::first();

        $hariMap = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];
        $today = now()->format('Y-m-d');
        $hari = $hariMap[now()->format('l')] ?? null;

        $ticket = DB::transaction(function () use ($validated, $authUser, $assignee, $lampiranPath, $activePeriode, $today, $hari) {
            $ticket = PermintaanLayanan::create([
                'kode_tiket' => PermintaanLayanan::generateKodeTiket(),
                'requester_id' => $authUser->id,
                'assignee_id' => $assignee->id,
                'jenis_layanan' => $validated['jenis_layanan'],
                'judul' => trim($validated['judul']),
                'deskripsi' => trim((string) ($validated['deskripsi'] ?? '')) ?: null,
                'lokasi' => trim((string) ($validated['lokasi'] ?? '')) ?: null,
                'prioritas' => $validated['prioritas'],
                'warna_tiket' => !empty($validated['warna_tiket']) ? $validated['warna_tiket'] : null,
                'lampiran' => $lampiranPath,
                'status' => 'Menunggu',
            ]);

            $uraianLines = ["[{$ticket->jenis_layanan}] {$ticket->judul}"];
            if (!empty($ticket->lokasi)) {
                $uraianLines[] = "Lokasi: {$ticket->lokasi}";
            }
            $unitPemohon = $authUser->unit ? " ({$authUser->unit})" : '';
            $uraianLines[] = "Pemohon: {$authUser->name}{$unitPemohon}";
            $uraian = implode("\n", $uraianLines);

            $kegiatan = Kegiatan::create([
                'user_id' => $assignee->id,
                'periode_akademik_id' => $activePeriode?->id,
                'kategori' => 'Rutinitas',
                'source_type' => 'layanan:' . $ticket->id,
                'uraian_tugas' => $uraian,
                'hari' => $hari,
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
                'estimasi_tanggal_mulai' => $today,
                'estimasi_tanggal_selesai' => $today,
                'status' => 'Belum Dimulai',
                'durasi_detik' => 0,
            ]);

            $ticket->update(['kegiatan_id' => $kegiatan->id]);

            return $ticket;
        });

        Alert::success('Permintaan Terkirim', "Tiket {$ticket->kode_tiket} telah dikirim ke {$assignee->name} dan otomatis masuk ke daftar tugas Rutinitas-nya.")
            ->toToast()->autoClose(4500)->timerProgressBar();

        return redirect()->route('permintaan-layanan.index', ['tab' => 'saya']);
    }

    /**
     * AJAX endpoint untuk mengubah warna kustom kartu tiket (tanpa refresh).
     */
    public function updateColor(Request $request, PermintaanLayanan $permintaanLayanan)
    {
        $authUser = Auth::user();
        if (!$authUser || ((int) $permintaanLayanan->assignee_id !== (int) $authUser->id && !$this->canManageAllTickets($authUser))) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki izin mengubah warna tiket ini.'], 403);
        }

        $validated = $request->validate([
            'warna_tiket' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $permintaanLayanan->update(['warna_tiket' => $validated['warna_tiket']]);

        return response()->json([
            'success' => true,
            'warna_tiket' => $validated['warna_tiket'],
            'message' => "Warna tiket {$permintaanLayanan->kode_tiket} berhasil diperbarui.",
        ]);
    }

    /**
     * AJAX endpoint untuk Drag-and-Drop Kanban (pindah kolom tanpa refresh halaman).
     */
    public function move(Request $request, PermintaanLayanan $permintaanLayanan)
    {
        $authUser = Auth::user();
        if (!$authUser || ((int) $permintaanLayanan->assignee_id !== (int) $authUser->id && !$this->canManageAllTickets($authUser))) {
            return response()->json(['success' => false, 'message' => 'Hanya staf LPTI yang ditugaskan, Pimpinan LPTI, atau Administrator yang dapat memindahkan tiket.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Menunggu,Sedang Ditangani,Selesai'],
            'catatan_penyelesaian' => ['nullable', 'string', 'max:1500'],
            'durasi_menit' => ['nullable', 'integer', 'min:5', 'max:720'],
        ]);

        $targetStatus = $validated['status'];
        $now = now();

        if ($targetStatus === 'Menunggu') {
            $permintaanLayanan->update([
                'status' => 'Menunggu',
                'started_at' => null,
                'completed_at' => null,
            ]);
            if ($permintaanLayanan->kegiatan) {
                $permintaanLayanan->kegiatan->update([
                    'status' => 'Belum Dimulai',
                    'last_started_at' => null,
                ]);
            }
            return response()->json([
                'success' => true,
                'message' => "Tiket {$permintaanLayanan->kode_tiket} dikembalikan ke antrean Menunggu.",
                'status' => 'Menunggu',
            ]);
        }

        if ($targetStatus === 'Sedang Ditangani') {
            $permintaanLayanan->update([
                'status' => 'Sedang Ditangani',
                'started_at' => $permintaanLayanan->started_at ?: $now,
                'completed_at' => null,
            ]);
            if ($permintaanLayanan->kegiatan) {
                $permintaanLayanan->kegiatan->update([
                    'status' => 'Berjalan',
                    'tanggal_mulai' => $now->format('Y-m-d'),
                    'waktu_mulai' => $permintaanLayanan->started_at ? $permintaanLayanan->started_at->format('H:i:s') : $now->format('H:i:s'),
                    'last_started_at' => $now,
                ]);
            }
            return response()->json([
                'success' => true,
                'message' => "Tiket {$permintaanLayanan->kode_tiket} sedang ditangani (timer berjalan).",
                'status' => 'Sedang Ditangani',
                'started_label' => $now->translatedFormat('d M, H:i'),
            ]);
        }

        // Target: Selesai
        $catatan = trim((string) ($validated['catatan_penyelesaian'] ?? ''));
        if ($catatan === '') {
            $catatan = 'Penanganan layanan selesai dilakukan.';
        }

        $startedAt = $permintaanLayanan->started_at ?: $now->copy()->subMinutes(30);
        if (!empty($validated['durasi_menit'])) {
            $durasiDetik = ((int) $validated['durasi_menit']) * 60;
        } else {
            $elapsed = (int) abs($now->diffInSeconds($startedAt));
            $durasiDetik = max(900, $elapsed);
        }

        $permintaanLayanan->update([
            'status' => 'Selesai',
            'started_at' => $permintaanLayanan->started_at ?: $now->copy()->subSeconds($durasiDetik),
            'completed_at' => $now,
            'catatan_penyelesaian' => $catatan,
        ]);

        if ($permintaanLayanan->kegiatan) {
            $mulaiTime = $permintaanLayanan->started_at
                ? $permintaanLayanan->started_at->format('H:i:s')
                : $now->copy()->subSeconds($durasiDetik)->format('H:i:s');

            $permintaanLayanan->kegiatan->update([
                'status' => 'Menunggu Validasi',
                'tanggal_mulai' => $permintaanLayanan->started_at ? $permintaanLayanan->started_at->format('Y-m-d') : $now->format('Y-m-d'),
                'tanggal_selesai' => $now->format('Y-m-d'),
                'waktu_mulai' => $mulaiTime,
                'waktu_selesai' => $now->format('H:i:s'),
                'durasi_detik' => $durasiDetik,
                'hasil_kerja' => $catatan,
                'last_started_at' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Tiket {$permintaanLayanan->kode_tiket} selesai & tercatat ke kinerja Rutinitas.",
            'status' => 'Selesai',
            'catatan_penyelesaian' => $catatan,
            'completed_label' => $now->translatedFormat('d M, H:i'),
        ]);
    }

    /**
     * Staf Support mulai menangani tiket (otomatis jalankan timer kegiatan Rutinitas).
     */
    public function start(PermintaanLayanan $permintaanLayanan)
    {
        $authUser = Auth::user();
        if (!$authUser || ((int) $permintaanLayanan->assignee_id !== (int) $authUser->id && !$this->canManageAllTickets($authUser))) {
            abort(403, 'Anda tidak memiliki akses untuk menangani permintaan ini.');
        }

        if ($permintaanLayanan->status !== 'Menunggu') {
            Alert::info('Info', 'Permintaan ini sudah diproses sebelumnya.')->toToast()->autoClose(3000);
            return redirect()->route('permintaan-layanan.index', ['tab' => 'masuk']);
        }

        $now = now();
        $permintaanLayanan->update([
            'status' => 'Sedang Ditangani',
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

        Alert::success('Mulai Ditangani', "Timer kinerja untuk {$permintaanLayanan->kode_tiket} telah berjalan.")
            ->toToast()->autoClose(3500)->timerProgressBar();

        return redirect()->route('permintaan-layanan.index', ['tab' => 'masuk']);
    }

    /**
     * Staf Support menyelesaikan tiket & kirim hasil kerja ke validasi atasan.
     */
    public function complete(Request $request, PermintaanLayanan $permintaanLayanan)
    {
        $authUser = Auth::user();
        if (!$authUser || ((int) $permintaanLayanan->assignee_id !== (int) $authUser->id && !$this->canManageAllTickets($authUser))) {
            abort(403, 'Anda tidak memiliki akses untuk menyelesaikan permintaan ini.');
        }

        $validated = $request->validate([
            'catatan_penyelesaian' => ['required', 'string', 'max:1500'],
            'durasi_menit' => ['nullable', 'integer', 'min:5', 'max:720'],
        ], [
            'catatan_penyelesaian.required' => 'Catatan hasil penanganan wajib diisi.',
        ]);

        $now = now();
        $startedAt = $permintaanLayanan->started_at ?: $now->copy()->subMinutes(30);

        if (!empty($validated['durasi_menit'])) {
            $durasiDetik = ((int) $validated['durasi_menit']) * 60;
        } else {
            $elapsed = (int) abs($now->diffInSeconds($startedAt));
            $durasiDetik = max(900, $elapsed); // minimal 15 menit jika selesai cepat
        }

        $permintaanLayanan->update([
            'status' => 'Selesai',
            'started_at' => $permintaanLayanan->started_at ?: $now->copy()->subSeconds($durasiDetik),
            'completed_at' => $now,
            'catatan_penyelesaian' => trim($validated['catatan_penyelesaian']),
        ]);

        if ($permintaanLayanan->kegiatan) {
            $mulaiTime = $permintaanLayanan->started_at
                ? $permintaanLayanan->started_at->format('H:i:s')
                : $now->copy()->subSeconds($durasiDetik)->format('H:i:s');

            $permintaanLayanan->kegiatan->update([
                'status' => 'Menunggu Validasi',
                'tanggal_mulai' => $permintaanLayanan->started_at ? $permintaanLayanan->started_at->format('Y-m-d') : $now->format('Y-m-d'),
                'tanggal_selesai' => $now->format('Y-m-d'),
                'waktu_mulai' => $mulaiTime,
                'waktu_selesai' => $now->format('H:i:s'),
                'durasi_detik' => $durasiDetik,
                'hasil_kerja' => trim($validated['catatan_penyelesaian']),
                'last_started_at' => null,
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Tiket {$permintaanLayanan->kode_tiket} selesai & tercatat ke kinerja Rutinitas.",
                'status' => 'Selesai',
                'catatan_penyelesaian' => trim($validated['catatan_penyelesaian']),
                'completed_label' => $now->translatedFormat('d M, H:i'),
            ]);
        }

        Alert::success('Layanan Selesai', "Tiket {$permintaanLayanan->kode_tiket} selesai dan otomatis tercatat sebagai kinerja Rutinitas (Menunggu Validasi atasan).")
            ->toToast()->autoClose(4500)->timerProgressBar();

        return redirect()->route('permintaan-layanan.index', ['tab' => 'masuk']);
    }

    /**
     * Batalkan permintaan (hanya pemohon saat masih Menunggu, atau Admin).
     */
    public function cancel(PermintaanLayanan $permintaanLayanan)
    {
        $authUser = Auth::user();
        $isOwner = $authUser && (int) $permintaanLayanan->requester_id === (int) $authUser->id;
        $isAdmin = $authUser && ($authUser->isAdmin() || $authUser->isSuperAdmin());

        if (!$isOwner && !$isAdmin) {
            abort(403, 'Anda tidak berhak membatalkan permintaan ini.');
        }

        if ($permintaanLayanan->status !== 'Menunggu' && !$isAdmin) {
            Alert::warning('Tidak Dapat Dibatalkan', 'Permintaan yang sudah ditangani tidak dapat dibatalkan.')->toToast()->autoClose(3500);
            return redirect()->route('permintaan-layanan.index', ['tab' => 'saya']);
        }

        if ($permintaanLayanan->kegiatan && $permintaanLayanan->kegiatan->status === 'Belum Dimulai') {
            $permintaanLayanan->kegiatan->delete();
        }

        $permintaanLayanan->update(['status' => 'Dibatalkan']);

        Alert::success('Dibatalkan', "Permintaan {$permintaanLayanan->kode_tiket} berhasil dibatalkan.")
            ->toToast()->autoClose(3500)->timerProgressBar();

        return redirect()->route('permintaan-layanan.index', ['tab' => 'saya']);
    }

    /**
     * Tampilkan lampiran secara aman (cPanel-safe fallback).
     */
    public function lampiran(PermintaanLayanan $permintaanLayanan)
    {
        if (!$permintaanLayanan->lampiran || !Storage::disk('public')->exists($permintaanLayanan->lampiran)) {
            abort(404);
        }

        return Storage::disk('public')->response($permintaanLayanan->lampiran);
    }

    private function isPimpinanLpti(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        $jab = strtoupper(trim((string) ($user->jabatan ?? '')));
        $unit = strtoupper(trim((string) ($user->unit ?? '')));
        return str_contains($jab, 'KEPALA LPTI')
            || str_contains($jab, 'KA. LPTI')
            || str_contains($jab, 'KA. UPT LPTI')
            || str_contains($jab, 'KA. LEMBAGA PENGEMBANGAN TEKNOLOGI INFORMASI')
            || ((str_contains($unit, 'LPTI') || str_contains($unit, 'TEKNOLOGI INFORMASI'))
                && (str_contains($jab, 'KEPALA') || str_contains($jab, 'KA.')));
    }

    private function isLptiMember(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        $jab = strtoupper(trim((string) ($user->jabatan ?? '')));
        $unit = strtoupper(trim((string) ($user->unit ?? '')));
        if (str_contains($unit, 'PRODI') || str_contains($jab, 'PRODI')) {
            return false;
        }
        return str_contains($unit, 'LPTI')
            || str_contains($unit, 'TEKNOLOGI INFORMASI')
            || str_contains($unit, 'TEKNIK INFORMASI')
            || str_contains($jab, 'LPTI')
            || str_contains($jab, 'LEMBAGA PENGEMBANGAN TEKNOLOGI INFORMASI');
    }

    private function canManageAllTickets(?User $user): bool
    {
        return $user && ($user->isAdmin() || $user->isSuperAdmin() || $this->isPimpinanLpti($user));
    }
}
