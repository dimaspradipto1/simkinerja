<?php

namespace App\Http\Controllers;

use App\Models\KepanitiaanPresensi;
use App\Models\KepanitiaanSesiAbsensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalModulController extends Controller
{
    /**
     * Halaman Portal Pilih Modul setelah Login (SIM Kinerja & Kepanitiaan).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        KepanitiaanSesiAbsensi::deleteWithoutKepanitiaan();

        $canAccessKinerja = $user->canAccessKinerja();
        $canAccessKepanitiaan = $user->canAccessAbsensi();

        // Ambil sesi absensi kepanitiaan yang sedang aktif (is_active = true), terbaru -> lama
        $activeKepanitiaanSessions = collect();
        $userPresensiMap = collect();

        if ($canAccessKepanitiaan) {
            $activeKepanitiaanSessions = KepanitiaanSesiAbsensi::with(['kepanitiaan', 'periodeAkademik'])
                ->where('is_active', true)
                ->whereHas('kepanitiaan', fn ($q) => $q->where('kategori', 'Kepanitiaan'))
                ->orderByDesc('tanggal')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            if ($activeKepanitiaanSessions->isNotEmpty()) {
                $userPresensiMap = KepanitiaanPresensi::where('user_id', $user->id)
                    ->whereIn('kepanitiaan_sesi_absensi_id', $activeKepanitiaanSessions->pluck('id'))
                    ->get()
                    ->keyBy('kepanitiaan_sesi_absensi_id');
            }
        }

        // Susun daftar role SIM Kinerja untuk sisi kanan saat card SIM Kinerja dipilih
        $kinerjaRoles = [];
        if ($canAccessKinerja) {
            $unitLabel = $user->unit ?: 'Universitas Ibnu Sina';

            if ($user->isSuperAdmin()) {
                $kinerjaRoles[] = [
                    'title' => 'Super Admin',
                    'subtitle' => $unitLabel,
                    'url' => route('dashboard'),
                ];
            } elseif ($user->isAdmin()) {
                $kinerjaRoles[] = [
                    'title' => 'Administrator',
                    'subtitle' => $unitLabel,
                    'url' => route('dashboard'),
                ];
            }

            if (!empty($user->jabatan) && $user->jabatan !== '-') {
                $jabUpper = strtoupper(trim($user->jabatan));
                if (!in_array($jabUpper, ['SUPERADMIN', 'ADMIN'], true)) {
                    $kinerjaRoles[] = [
                        'title' => $user->jabatan,
                        'subtitle' => $unitLabel,
                        'url' => route('dashboard'),
                    ];
                }
            }

            if (empty($kinerjaRoles)) {
                $kinerjaRoles[] = [
                    'title' => 'Staff / Pegawai',
                    'subtitle' => $unitLabel,
                    'url' => route('dashboard'),
                ];
            }
        }

        $defaultModule = $request->query('modul');
        if (!in_array($defaultModule, ['simkinerja', 'kepanitiaan'], true)) {
            $defaultModule = $canAccessKinerja ? 'simkinerja' : 'kepanitiaan';
        }

        return view('pages.portal.index', compact(
            'user',
            'canAccessKinerja',
            'canAccessKepanitiaan',
            'kinerjaRoles',
            'activeKepanitiaanSessions',
            'userPresensiMap',
            'defaultModule'
        ));
    }
}
