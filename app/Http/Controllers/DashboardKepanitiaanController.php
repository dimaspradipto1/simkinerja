<?php

namespace App\Http\Controllers;

use App\Models\KepanitiaanPresensi;
use App\Models\KepanitiaanSesiAbsensi;
use App\Models\Lpj;
use App\Models\SkKepanitiaan;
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

        if (!$user->canAccessAbsensi() && !$user->canAccessLpj()) {
            return redirect()->route('portal.modul')
                ->with('error', 'Anda tidak memiliki akses ke Modul Kepanitiaan.');
        }

        session(['active_module' => 'kepanitiaan']);

        KepanitiaanSesiAbsensi::deleteWithoutKepanitiaan();

        $isAdmin = $user->isAdmin() || $user->isSuperAdmin();
        $canViewAllLpj = $isAdmin || $user->isTimEvaluasi() || $user->isPimpinanRektorat();

        $activeSessions = KepanitiaanSesiAbsensi::with(['kepanitiaan', 'periodeAkademik'])
            ->withCount('presensis')
            ->where('is_active', true)
            ->whereHas('kepanitiaan', fn ($q) => $q->where('kategori', 'Kepanitiaan'))
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $totalSessions = KepanitiaanSesiAbsensi::whereHas('kepanitiaan', fn ($q) => $q->where('kategori', 'Kepanitiaan'))
            ->count();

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

        $lpjQuery = Lpj::with(['user', 'kepanitiaan'])->latest();
        if (!$canViewAllLpj) {
            $lpjQuery->where('user_id', $user->id);
        }
        $totalLpj = (clone $lpjQuery)->count();
        $recentLpjs = $lpjQuery->take(6)->get();

        $totalSk = SkKepanitiaan::count();

        return view('pages.kepanitiaan.dashboard', compact(
            'user',
            'isAdmin',
            'activeSessions',
            'totalSessions',
            'userPresensiMap',
            'totalPresensi',
            'totalLpj',
            'recentLpjs',
            'totalSk'
        ));
    }
}
