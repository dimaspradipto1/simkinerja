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

        $canAccessKinerja = ($user->canAccessKinerja() || $user->hasActualAdminPrivilege()) && \App\Models\ModuleAccess::userCanAccess($user, 'simkinerja');
        $canAccessKepanitiaan = ($user->canAccessAbsensi() || $user->hasActualAdminPrivilege()) && \App\Models\ModuleAccess::userCanAccess($user, 'kepanitiaan');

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

        // Susun daftar role SIM Kinerja (memisahkan role Admin Sistem dan role Jabatan/Pegawai)
        $kinerjaRoles = [];
        if ($canAccessKinerja) {
            $unitLabel = $user->unit ?: 'Universitas Ibnu Sina';

            if ($user->hasActualSuperAdminPrivilege()) {
                $kinerjaRoles[] = [
                    'title' => 'Super Admin',
                    'subtitle' => $unitLabel,
                    'mode' => 'admin',
                    'url' => route('portal.select-role', ['mode' => 'admin', 'label' => 'Super Admin']),
                ];
            } elseif ($user->hasActualAdminPrivilege()) {
                $kinerjaRoles[] = [
                    'title' => 'Administrator',
                    'subtitle' => $unitLabel,
                    'mode' => 'admin',
                    'url' => route('portal.select-role', ['mode' => 'admin', 'label' => 'Administrator']),
                ];
            }

            if (!empty($user->jabatan) && $user->jabatan !== '-') {
                $jabUpper = strtoupper(trim($user->jabatan));
                if (!in_array($jabUpper, ['SUPERADMIN', 'ADMIN', 'ADMIN ICT', 'ADMIN LPTI'], true)) {
                    $kinerjaRoles[] = [
                        'title' => $user->jabatan,
                        'subtitle' => $unitLabel,
                        'mode' => 'jabatan',
                        'url' => route('portal.select-role', ['mode' => 'jabatan', 'label' => $user->jabatan]),
                    ];
                }
            }

            if (empty($kinerjaRoles)) {
                $kinerjaRoles[] = [
                    'title' => 'Staff / Pegawai',
                    'subtitle' => $unitLabel,
                    'mode' => 'jabatan',
                    'url' => route('portal.select-role', ['mode' => 'jabatan', 'label' => 'Staff / Pegawai']),
                ];
            }
        }

        // Susun daftar role Modul Kepanitiaan (memisahkan Admin dan Role Non-Admin/Panitia)
        $kepanitiaanRoles = [];
        if ($canAccessKepanitiaan) {
            $unitLabel = $user->unit ?: 'Universitas Ibnu Sina';

            if ($user->hasActualSuperAdminPrivilege()) {
                $kepanitiaanRoles[] = [
                    'title' => 'Super Admin',
                    'subtitle' => $unitLabel,
                    'mode' => 'admin',
                    'url' => route('portal.select-role', ['modul' => 'kepanitiaan', 'mode' => 'admin', 'label' => 'Super Admin']),
                ];
            } elseif ($user->hasActualAdminPrivilege()) {
                $kepanitiaanRoles[] = [
                    'title' => 'Administrator',
                    'subtitle' => $unitLabel,
                    'mode' => 'admin',
                    'url' => route('portal.select-role', ['modul' => 'kepanitiaan', 'mode' => 'admin', 'label' => 'Administrator']),
                ];
            }

            if ($user->isTimEvaluasi()) {
                $kepanitiaanRoles[] = [
                    'title' => 'Tim Evaluasi',
                    'subtitle' => $unitLabel,
                    'mode' => 'jabatan',
                    'url' => route('portal.select-role', ['modul' => 'kepanitiaan', 'mode' => 'jabatan', 'label' => 'Tim Evaluasi']),
                ];
            }

            if ($user->isKoordinatorPanitia()) {
                $kepanitiaanRoles[] = [
                    'title' => 'Koordinator Panitia',
                    'subtitle' => $unitLabel,
                    'mode' => 'jabatan',
                    'url' => route('portal.select-role', ['modul' => 'kepanitiaan', 'mode' => 'jabatan', 'label' => 'Koordinator Panitia']),
                ];
            }

            if (!empty($user->jabatan) && $user->jabatan !== '-') {
                $jabUpper = strtoupper(trim($user->jabatan));
                if (!in_array($jabUpper, ['SUPERADMIN', 'ADMIN', 'ADMIN ICT', 'ADMIN LPTI'], true)) {
                    $kepanitiaanRoles[] = [
                        'title' => $user->jabatan,
                        'subtitle' => $unitLabel,
                        'mode' => 'jabatan',
                        'url' => route('portal.select-role', ['modul' => 'kepanitiaan', 'mode' => 'jabatan', 'label' => $user->jabatan]),
                    ];
                }
            }

            if (empty($kepanitiaanRoles)) {
                $kepanitiaanRoles[] = [
                    'title' => 'Panitia / Peserta',
                    'subtitle' => $unitLabel,
                    'mode' => 'jabatan',
                    'url' => route('portal.select-role', ['modul' => 'kepanitiaan', 'mode' => 'jabatan', 'label' => 'Panitia / Peserta']),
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
            'kepanitiaanRoles',
            'activeKepanitiaanSessions',
            'userPresensiMap',
            'defaultModule'
        ));
    }

    /**
     * Aktifkan role terpilih (admin vs jabatan/non-admin) di session lalu masuk ke Dashboard modul terkait.
     */
    public function selectRole(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $modul = $request->query('modul', 'simkinerja');
        if (!in_array($modul, ['simkinerja', 'kepanitiaan'], true)) {
            $modul = 'simkinerja';
        }

        $mode = $request->query('mode', 'jabatan');
        $label = trim((string) $request->query('label', ''));

        if ($mode === 'admin' && $user->hasActualAdminPrivilege()) {
            session([
                'active_role_mode' => 'admin',
                'active_role_label' => $label !== '' ? $label : ($user->hasActualSuperAdminPrivilege() ? 'Super Admin' : 'Administrator'),
                'active_module' => $modul,
            ]);
        } else {
            session([
                'active_role_mode' => 'jabatan',
                'active_role_label' => $label !== '' ? $label : ($user->jabatan ?: 'Staff / Pegawai'),
                'active_module' => $modul,
            ]);
        }

        if ($modul === 'kepanitiaan') {
            return redirect()->route('dashboard.kepanitiaan');
        }

        return redirect()->route('dashboard');
    }
}
