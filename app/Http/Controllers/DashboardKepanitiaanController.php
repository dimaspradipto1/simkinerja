<?php

namespace App\Http\Controllers;

use App\Models\JenisKepanitiaan;
use App\Models\Kepanitiaan;
use App\Models\KepanitiaanPresensi;
use App\Models\KepanitiaanSesiAbsensi;
use App\Models\Lpj;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardKepanitiaanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->canAccessAbsensi() && !$user->canAccessLpj() && !$user->hasActualAdminPrivilege()) {
            return redirect()->route('portal.modul')
                ->with('error', 'Anda tidak memiliki akses ke Modul Kepanitiaan.');
        }

        session(['active_module' => 'kepanitiaan']);

        KepanitiaanSesiAbsensi::deleteWithoutKepanitiaan();

        $isAdmin = $user->isAdmin() || $user->isSuperAdmin();
        $isRektorat = $user->isPimpinanRektorat();

        $allKepanitiaans = Kepanitiaan::with(['jenisKepanitiaan', 'skKepanitiaan', 'periodeAkademik', 'sesiAbsensis', 'lpjs'])
            ->orderByDesc('id')
            ->get();

        // Scope kepanitiaan sesuai role (Admin/Rektorat = semua; Staff/Ketua/Anggota = kepanitiaan di SK-nya)
        if ($isAdmin || $isRektorat) {
            $kepanitiaans = $allKepanitiaans;
        } else {
            $kepanitiaans = $allKepanitiaans->filter(fn (Kepanitiaan $kp) => $kp->resolveUserRoleTier($user) !== 'none')->values();
        }

        $myKepanitiaanIds = $kepanitiaans->pluck('id');

        $activeSessionsQuery = KepanitiaanSesiAbsensi::with(['kepanitiaan', 'periodeAkademik'])
            ->withCount('presensis')
            ->where('is_active', true)
            ->whereHas('kepanitiaan', fn ($q) => $q->where('kategori', 'Kepanitiaan'))
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (!$isAdmin && !$isRektorat && $myKepanitiaanIds->isNotEmpty()) {
            $activeSessionsQuery->whereIn('kepanitiaan_id', $myKepanitiaanIds);
        }

        $activeSessions = $activeSessionsQuery->get();

        $userPresensiMap = collect();
        if ($activeSessions->isNotEmpty()) {
            $userPresensiMap = KepanitiaanPresensi::where('user_id', $user->id)
                ->whereIn('kepanitiaan_sesi_absensi_id', $activeSessions->pluck('id'))
                ->get()
                ->keyBy('kepanitiaan_sesi_absensi_id');
        }

        $totalPresensi = $isAdmin
            ? KepanitiaanPresensi::count()
            : KepanitiaanPresensi::where('user_id', $user->id)->count();

        $pendingLpjCount = $isAdmin || $isRektorat
            ? Lpj::where('status_validasi', 'Menunggu Validasi')->count()
            : Lpj::whereIn('kepanitiaan_id', $myKepanitiaanIds)->count();

        $totalMasterJenis = JenisKepanitiaan::where('is_active', true)->count();

        return view('pages.kepanitiaan.dashboard', compact(
            'user',
            'isAdmin',
            'kepanitiaans',
            'activeSessions',
            'userPresensiMap',
            'totalPresensi',
            'pendingLpjCount',
            'totalMasterJenis'
        ));
    }
}
