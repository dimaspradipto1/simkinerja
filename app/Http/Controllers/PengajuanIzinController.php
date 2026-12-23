<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PengajuanIzinController extends Controller
{
    /**
     * Staf mengajukan Izin / Sakit / Cuti / Dinas Luar.
     */
    public function store(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'jenis' => ['required', 'in:Sakit,Izin,Cuti,Dinas Luar'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['required', 'string', 'min:3', 'max:1000'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $start = Carbon::parse($validated['tanggal_mulai']);
        $end = Carbon::parse($validated['tanggal_selesai']);
        $jumlahHariKerja = PengajuanIzin::hitungHariKerja($start, $end);

        $buktiPath = null;
        if ($request->hasFile('bukti_file')) {
            $buktiPath = $request->file('bukti_file')->store('bukti_izin', 'public');
        }

        // Tentukan atasan langsung berdasarkan OTK (supervisor_id)
        $supervisorId = $authUser->supervisor_id;
        $autoApprove = $authUser->isSuperAdmin() || ($authUser->isPimpinanRektorat() && !$supervisorId);

        $pengajuan = PengajuanIzin::create([
            'user_id' => $authUser->id,
            'supervisor_id' => $supervisorId,
            'jenis' => $validated['jenis'],
            'tanggal_mulai' => $start->toDateString(),
            'tanggal_selesai' => $end->toDateString(),
            'jumlah_hari_kerja' => $jumlahHariKerja,
            'keterangan' => trim($validated['keterangan']),
            'bukti_file' => $buktiPath,
            'status' => $autoApprove ? 'Disetujui' : 'Menunggu',
            'approved_by' => $autoApprove ? $authUser->id : null,
            'approved_at' => $autoApprove ? now() : null,
        ]);

        if ($autoApprove) {
            $pengajuan->syncToAbsensiHarian();
            return redirect()->back()
                ->with('active_tab', 'pengajuan-izin')
                ->with('success', 'Pengajuan ' . $pengajuan->jenis . ' (' . $jumlahHariKerja . ' hari kerja) berhasil dicatat dan disinkronkan ke Absensi Kinerja.');
        }

        $supervisorName = $authUser->supervisor?->name ?? 'Atasan Langsung';

        return redirect()->back()
            ->with('active_tab', 'pengajuan-izin')
            ->with('success', 'Pengajuan ' . $pengajuan->jenis . ' (' . $jumlahHariKerja . ' hari kerja) berhasil dikirim ke ' . $supervisorName . ' untuk persetujuan.');
    }

    /**
     * Atasan langsung / pimpinan OTK / admin menyetujui pengajuan izin.
     */
    public function approve(Request $request, PengajuanIzin $pengajuanIzin)
    {
        $authUser = Auth::user();
        if (!$authUser || !$this->canApprove($authUser, $pengajuanIzin)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menyetujui pengajuan ini.'], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk menyetujui pengajuan ini.');
        }

        $pengajuanIzin->update([
            'status' => 'Disetujui',
            'approved_by' => $authUser->id,
            'approved_at' => now(),
            'catatan_atasan' => $request->input('catatan_atasan') ?: $pengajuanIzin->catatan_atasan,
        ]);

        // Otomatis sinkronkan ke tabel absensi_kinerja_harians untuk hari kerja (Senin-Jumat)
        $pengajuanIzin->syncToAbsensiHarian();

        $msg = 'Pengajuan ' . $pengajuanIzin->jenis . ' milik ' . ($pengajuanIzin->user?->name ?? 'Pegawai') . ' telah disetujui dan disinkronkan ke Absensi Kinerja.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->back()->with('active_tab', 'pengajuan-izin')->with('success', $msg);
    }

    /**
     * Atasan langsung / pimpinan OTK / admin menolak pengajuan izin.
     */
    public function reject(Request $request, PengajuanIzin $pengajuanIzin)
    {
        $authUser = Auth::user();
        if (!$authUser || !$this->canApprove($authUser, $pengajuanIzin)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menolak pengajuan ini.'], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk menolak pengajuan ini.');
        }

        $validated = $request->validate([
            'catatan_atasan' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $pengajuanIzin->update([
            'status' => 'Ditolak',
            'approved_by' => $authUser->id,
            'approved_at' => now(),
            'catatan_atasan' => trim($validated['catatan_atasan']),
        ]);

        $msg = 'Pengajuan ' . $pengajuanIzin->jenis . ' milik ' . ($pengajuanIzin->user?->name ?? 'Pegawai') . ' telah ditolak.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->back()->with('active_tab', 'pengajuan-izin')->with('success', $msg);
    }

    /**
     * Pemilik membatalkan pengajuan yang masih Menunggu (atau admin menghapus).
     */
    public function destroy(Request $request, PengajuanIzin $pengajuanIzin)
    {
        $authUser = Auth::user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        $isAdmin = $authUser->isAdmin() || $authUser->isSuperAdmin();
        $isOwnerPending = ((int) $pengajuanIzin->user_id === (int) $authUser->id) && $pengajuanIzin->status === 'Menunggu';

        if (!$isAdmin && !$isOwnerPending) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Pengajuan yang sudah diproses tidak dapat dibatalkan.'], 403);
            }
            abort(403, 'Pengajuan yang sudah diproses tidak dapat dibatalkan.');
        }

        if ($pengajuanIzin->bukti_file && Storage::disk('public')->exists($pengajuanIzin->bukti_file)) {
            Storage::disk('public')->delete($pengajuanIzin->bukti_file);
        }

        $pengajuanIzin->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Pengajuan izin berhasil dibatalkan.']);
        }

        return redirect()->back()->with('active_tab', 'pengajuan-izin')->with('success', 'Pengajuan izin berhasil dibatalkan.');
    }

    /**
     * Cek apakah user berhak menyetujui/menolak pengajuan sesuai hierarki OTK.
     */
    private function canApprove(User $authUser, PengajuanIzin $pengajuan): bool
    {
        if ($authUser->isAdmin() || $authUser->isSuperAdmin()) {
            return true;
        }

        // Tidak boleh menyetujui pengajuan diri sendiri (kecuali admin/superadmin)
        if ((int) $pengajuan->user_id === (int) $authUser->id) {
            return false;
        }

        // Atasan langsung
        if ((int) $pengajuan->supervisor_id === (int) $authUser->id) {
            return true;
        }

        // Pimpinan di atasnya dalam hierarki OTK
        if (method_exists($authUser, 'getAllSubordinateIds')) {
            $subIds = $authUser->getAllSubordinateIds();
            if (in_array((int) $pengajuan->user_id, array_map('intval', $subIds), true)) {
                return true;
            }
        }

        // Pimpinan Rektorat dapat menyetujui pengajuan di lingkup universitas
        return $authUser->isPimpinanRektorat();
    }
}
