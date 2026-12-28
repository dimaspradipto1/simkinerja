<?php

namespace App\Http\Controllers;

use App\Models\ExternalApp;
use App\Models\ModuleAccess;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RealRashid\SweetAlert\Facades\Alert;

class PengaturanModulController extends Controller
{
    /**
     * Daftar semua modul (internal & SSO eksternal) + tombol Create & Detail Akses OTK.
     */
    public function index()
    {
        $modules = ModuleAccess::getAllModules();
        $totalOtkUsers = $this->getActiveOtkUsersCount();

        return view('pages.pengaturan-modul.index', compact('modules', 'totalOtkUsers'));
    }

    /**
     * Buat modul baru (eksternal / SSO) langsung dari Pengaturan Modul.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-zA-Z0-9_-]+$/', Rule::unique('external_apps', 'code')],
            'description' => ['nullable', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255'],
            'sso_callback_path' => ['nullable', 'string', 'max:120'],
            'icon' => ['nullable', 'string', 'max:60'],
            'icon_bg' => ['nullable', 'string', 'max:20'],
            'icon_color' => ['nullable', 'string', 'max:20'],
            'access_mode' => ['required', 'in:all,restricted'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.regex' => 'Kode modul hanya boleh huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'code.unique' => 'Kode modul tersebut sudah terdaftar.',
        ]);

        $code = strtolower(trim($validated['code']));
        if (in_array($code, ['simkinerja', 'kepanitiaan'], true)) {
            Alert::warning('Kode Sudah Dipakai', 'Kode simkinerja dan kepanitiaan adalah modul bawaan sistem.')
                ->toToast()->autoClose(4000);
            return back()->withInput();
        }

        $isActive = $request->boolean('is_active', true);

        ExternalApp::create([
            'code' => $code,
            'name' => trim($validated['name']),
            'description' => trim((string) ($validated['description'] ?? 'Modul Layanan UIS')),
            'url' => rtrim(trim($validated['url']), '/'),
            'sso_callback_path' => '/' . ltrim(trim((string) ($validated['sso_callback_path'] ?: '/sso/callback')), '/'),
            'sso_secret' => 'uis_sso_' . Str::random(40),
            'api_key' => 'uis_api_' . Str::random(40),
            'default_parent_title' => 'Layanan Operasional ' . trim($validated['name']),
            'icon' => trim((string) ($validated['icon'] ?: 'bi-grid-fill')),
            'icon_bg' => trim((string) ($validated['icon_bg'] ?: '#e8f5ec')),
            'icon_color' => trim((string) ($validated['icon_color'] ?: '#046B26')),
            'is_active' => $isActive,
            'sort_order' => (int) ExternalApp::max('sort_order') + 10,
        ]);

        if (ModuleAccess::tablesReady()) {
            ModuleAccess::syncModuleAccess($code, $validated['access_mode'], [], Auth::id(), $isActive);
        }

        Alert::success('Modul Ditambahkan', "Modul \"{$validated['name']}\" berhasil dibuat. Silakan atur hak akses stafnya.")
            ->toToast()->autoClose(4000)->timerProgressBar();

        return redirect()->route('pengaturan-modul.detail', $code);
    }

    /**
     * Perbarui informasi dasar modul (nama, deskripsi, URL, ikon, status aktif, mode akses).
     */
    public function update(Request $request, string $code)
    {
        $code = strtolower(trim($code));
        $isBuiltIn = in_array($code, ['simkinerja', 'kepanitiaan'], true);

        if ($isBuiltIn) {
            $validated = $request->validate([
                'access_mode' => ['required', 'in:all,restricted'],
                'is_active' => ['nullable', 'boolean'],
            ]);

            $isActive = $request->boolean('is_active', true);
            if ($code === 'simkinerja') {
                $isActive = true; // Modul inti tidak boleh dinonaktifkan penuh
            }

            if (ModuleAccess::tablesReady()) {
                $currentAllowed = ModuleAccess::getAllowedUserIds($code);
                ModuleAccess::syncModuleAccess($code, $validated['access_mode'], $currentAllowed, Auth::id(), $isActive);
            }
        } else {
            $app = ExternalApp::where('code', $code)->firstOrFail();

            $validated = $request->validate([
                'name' => ['required', 'string', 'max:100'],
                'description' => ['nullable', 'string', 'max:255'],
                'url' => ['required', 'url', 'max:255'],
                'sso_callback_path' => ['nullable', 'string', 'max:120'],
                'icon' => ['nullable', 'string', 'max:60'],
                'icon_bg' => ['nullable', 'string', 'max:20'],
                'icon_color' => ['nullable', 'string', 'max:20'],
                'access_mode' => ['required', 'in:all,restricted'],
                'is_active' => ['nullable', 'boolean'],
            ]);

            $isActive = $request->boolean('is_active', false);

            $app->update([
                'name' => trim($validated['name']),
                'description' => trim((string) ($validated['description'] ?? '')),
                'url' => rtrim(trim($validated['url']), '/'),
                'sso_callback_path' => '/' . ltrim(trim((string) ($validated['sso_callback_path'] ?: '/sso/callback')), '/'),
                'icon' => trim((string) ($validated['icon'] ?: 'bi-box-arrow-up-right')),
                'icon_bg' => trim((string) ($validated['icon_bg'] ?: '#e8f5ec')),
                'icon_color' => trim((string) ($validated['icon_color'] ?: '#046B26')),
                'is_active' => $isActive,
            ]);

            if (ModuleAccess::tablesReady()) {
                $currentAllowed = ModuleAccess::getAllowedUserIds($code);
                ModuleAccess::syncModuleAccess($code, $validated['access_mode'], $currentAllowed, Auth::id(), $isActive);
            }
        }

        Alert::success('Berhasil', 'Pengaturan modul berhasil diperbarui.')
            ->toToast()->autoClose(3500)->timerProgressBar();

        return redirect()->route('pengaturan-modul.index');
    }

    /**
     * Hapus modul eksternal kustom.
     */
    public function destroy(string $code)
    {
        $code = strtolower(trim($code));
        if (in_array($code, ['simkinerja', 'kepanitiaan'], true)) {
            Alert::warning('Tidak Diizinkan', 'Modul inti sistem tidak dapat dihapus.')
                ->toToast()->autoClose(3500);
            return redirect()->route('pengaturan-modul.index');
        }

        $app = ExternalApp::where('code', $code)->firstOrFail();
        $appName = $app->name;
        $app->delete();

        if (ModuleAccess::tablesReady()) {
            DB::table('module_user_access')->where('module_code', $code)->delete();
            DB::table('module_access_rules')->where('module_code', $code)->delete();
            ModuleAccess::clearCache($code);
        }

        Alert::success('Modul Dihapus', "Modul \"{$appName}\" berhasil dihapus.")
            ->toToast()->autoClose(3500)->timerProgressBar();

        return redirect()->route('pengaturan-modul.index');
    }

    /**
     * Halaman Detail: Pengaturan siapa saja yang berhak mengakses modul (berbasis Struktur OTK tanpa duplikasi).
     */
    public function detail(string $code)
    {
        $code = strtolower(trim($code));
        $module = ModuleAccess::getAllModules()->firstWhere('code', $code);

        if (!$module) {
            abort(404, 'Modul tidak ditemukan.');
        }

        $allowedUserIds = ModuleAccess::getAllowedUserIds($code);

        // Ambil seluruh pengguna aktif berdasarkan urutan resmi Struktur OTK (Single Source of Truth)
        $hasOtkTable = Schema::hasTable('otk_members');
        $query = User::query()
            ->where('users.is_active', true);

        if ($hasOtkTable) {
            $query->leftJoin('otk_members', 'users.id', '=', 'otk_members.user_id')
                ->leftJoin('users as sup', 'users.supervisor_id', '=', 'sup.id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.username',
                    'users.email',
                    'users.nidn',
                    'users.unit',
                    'users.jabatan',
                    'users.roles',
                    'otk_members.sort_order as otk_sort_order',
                    'sup.name as supervisor_name'
                )
                ->orderByRaw('CASE WHEN otk_members.sort_order IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('otk_members.sort_order', 'asc')
                ->orderBy('users.name', 'asc');
        } else {
            $query->select('id', 'name', 'username', 'email', 'nidn', 'unit', 'jabatan', 'roles')
                ->orderBy('unit', 'asc')
                ->orderBy('name', 'asc');
        }

        $users = $query->get();

        // Kelompokkan berdasarkan Unit OTK dengan tetap menjaga urutan kemunculan OTK
        $groupedUnits = $users->groupBy(function ($u) {
            $unit = trim((string) ($u->unit ?? ''));
            return $unit !== '' ? $unit : 'Unit Lainnya / Belum Ditetapkan';
        });

        $unitNames = $groupedUnits->keys()->values();

        return view('pages.pengaturan-modul.detail', compact(
            'module',
            'allowedUserIds',
            'users',
            'groupedUnits',
            'unitNames'
        ));
    }

    /**
     * Simpan perubahan hak akses modul berbasis OTK.
     */
    public function saveAccess(Request $request, string $code)
    {
        $code = strtolower(trim($code));
        $module = ModuleAccess::getAllModules()->firstWhere('code', $code);

        if (!$module) {
            abort(404, 'Modul tidak ditemukan.');
        }

        if (!ModuleAccess::tablesReady()) {
            Alert::error('Database Belum Siap', 'Jalankan php artisan migrate terlebih dahulu.')
                ->toToast()->autoClose(4000);
            return back();
        }

        $validated = $request->validate([
            'access_mode' => ['required', 'in:all,restricted'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active', true);
        if ($code === 'simkinerja') {
            $isActive = true;
        }

        $userIds = $validated['user_ids'] ?? [];
        ModuleAccess::syncModuleAccess($code, $validated['access_mode'], $userIds, Auth::id(), $isActive);

        if (!empty($module['external_app_id'])) {
            ExternalApp::where('id', $module['external_app_id'])->update(['is_active' => $isActive]);
        }

        $modeText = $validated['access_mode'] === 'all'
            ? 'Semua Pengguna Aktif'
            : ('Terbatas (' . count($userIds) . ' pengguna terpilih)');

        Alert::success('Hak Akses Disimpan', "Akses modul \"{$module['name']}\" diperbarui menjadi: {$modeText}.")
            ->toToast()->autoClose(4000)->timerProgressBar();

        return redirect()->route('pengaturan-modul.detail', $code);
    }

    private function getActiveOtkUsersCount(): int
    {
        return User::where('is_active', true)->count();
    }
}
