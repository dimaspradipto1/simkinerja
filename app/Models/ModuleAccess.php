<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModuleAccess
{
    public const RULES_CACHE_KEY = 'uis_module_access_rules_v1';
    public const USERS_CACHE_PREFIX = 'uis_module_user_ids_v1_';

    public static function tablesReady(): bool
    {
        try {
            return Schema::hasTable('module_access_rules') && Schema::hasTable('module_user_access');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Daftar modul bawaan sistem SIM Kinerja.
     */
    public static function builtInModules(): array
    {
        return [
            [
                'code' => 'simkinerja',
                'name' => 'SIM Kinerja',
                'description' => 'Dashboard, Rutinitas, Absensi & Pemantauan',
                'type' => 'internal',
                'url' => url('/dashboard'),
                'icon' => 'bi-bar-chart-line-fill',
                'icon_bg' => '#e8f5ec',
                'icon_color' => '#046B26',
                'external_app_id' => null,
            ],
            [
                'code' => 'kepanitiaan',
                'name' => 'Kepanitiaan',
                'description' => 'Dashboard Kepanitiaan, Absensi Barcode & LPJ',
                'type' => 'internal',
                'url' => url('/dashboard-kepanitiaan'),
                'icon' => 'bi-qr-code-scan',
                'icon_bg' => '#fef9c3',
                'icon_color' => '#b45309',
                'external_app_id' => null,
            ],
        ];
    }

    /**
     * Ambil seluruh aturan akses modul (cached).
     *
     * @return Collection<string, object>
     */
    public static function getRulesMap(): Collection
    {
        if (!self::tablesReady()) {
            return collect();
        }

        return Cache::remember(self::RULES_CACHE_KEY, 1800, function () {
            return DB::table('module_access_rules')->get()->keyBy('module_code');
        });
    }

    /**
     * Ambil daftar user_id yang diizinkan pada sebuah modul (cached).
     *
     * @return array<int, int>
     */
    public static function getAllowedUserIds(string $moduleCode): array
    {
        if (!self::tablesReady()) {
            return [];
        }

        $code = strtolower(trim($moduleCode));

        return Cache::remember(self::USERS_CACHE_PREFIX . $code, 1800, function () use ($code) {
            return DB::table('module_user_access')
                ->where('module_code', $code)
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        });
    }

    /**
     * Ambil gabungan seluruh modul (internal + eksternal SSO) beserta status & jumlah aksesnya.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function getAllModules(): Collection
    {
        $rules = self::getRulesMap();
        $userCounts = self::tablesReady()
            ? DB::table('module_user_access')
                ->select('module_code', DB::raw('COUNT(*) as total'))
                ->groupBy('module_code')
                ->pluck('total', 'module_code')
            : collect();

        $modules = collect();

        foreach (self::builtInModules() as $m) {
            $rule = $rules->get($m['code']);
            $m['is_active'] = $rule ? (bool) $rule->is_active : true;
            $m['access_mode'] = $rule ? (string) $rule->access_mode : 'all';
            $m['allowed_count'] = (int) ($userCounts[$m['code']] ?? 0);
            $modules->push($m);
        }

        if (Schema::hasTable('external_apps')) {
            $extApps = ExternalApp::orderBy('sort_order')->orderBy('id')->get();
            foreach ($extApps as $app) {
                $code = strtolower(trim((string) $app->code));
                $rule = $rules->get($code);
                $modules->push([
                    'code' => $code,
                    'name' => $app->name,
                    'description' => $app->description ?: 'Modul Integrasi SSO UIS',
                    'type' => 'sso',
                    'url' => $app->url,
                    'sso_callback_path' => $app->sso_callback_path ?: '/sso/callback',
                    'icon' => $app->icon ?: 'bi-box-arrow-up-right',
                    'icon_bg' => $app->icon_bg ?: '#e8f5ec',
                    'icon_color' => $app->icon_color ?: '#046B26',
                    'is_active' => (bool) $app->is_active,
                    'access_mode' => $rule ? (string) $rule->access_mode : 'all',
                    'allowed_count' => (int) ($userCounts[$code] ?? 0),
                    'external_app_id' => $app->id,
                ]);
            }
        }

        return $modules;
    }

    /**
     * Periksa apakah seorang user berhak mengakses modul tertentu.
     * Aturan tegas: jika modul sudah diatur, hanya pengguna yang DICENTANG yang aktif/tampil
     * (pengecualian safety-net: Admin/Superadmin selalu punya akses ke modul inti 'simkinerja').
     */
    public static function userCanAccess(?User $user, string $moduleCode): bool
    {
        if (!$user) {
            return false;
        }

        $code = strtolower(trim($moduleCode));

        // Safety-net agar Admin/Superadmin tidak pernah terkunci keluar dari modul inti SIM Kinerja
        if ($code === 'simkinerja' && ($user->isAdmin() || $user->isSuperAdmin())) {
            return true;
        }

        if (!self::tablesReady()) {
            return true;
        }

        $rule = self::getRulesMap()->get($code);

        if (!$rule) {
            return true;
        }

        if (!$rule->is_active) {
            return false;
        }

        if ($rule->access_mode === 'all') {
            return true;
        }

        $allowedIds = self::getAllowedUserIds($code);
        return in_array((int) $user->id, $allowedIds, true);
    }

    /**
     * Ambil daftar aplikasi eksternal (SSO) aktif yang boleh diakses oleh user tertentu.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function getActiveAppsForUser(?User $user): Collection
    {
        return ExternalApp::getActiveApps()
            ->filter(fn ($app) => self::userCanAccess($user, (string) ($app['code'] ?? '')))
            ->values();
    }

    /**
     * Simpan aturan akses dan daftar pengguna terpilih untuk sebuah modul.
     *
     * @param  array<int, int>  $userIds
     */
    public static function syncModuleAccess(string $moduleCode, string $accessMode, array $userIds, ?int $actorId = null, ?bool $isActive = null): void
    {
        $code = strtolower(trim($moduleCode));
        $mode = in_array($accessMode, ['all', 'restricted'], true) ? $accessMode : 'all';

        $existing = DB::table('module_access_rules')->where('module_code', $code)->first();
        $activeVal = $isActive !== null ? $isActive : ($existing ? (bool) $existing->is_active : true);

        DB::table('module_access_rules')->updateOrInsert(
            ['module_code' => $code],
            [
                'access_mode' => $mode,
                'is_active' => $activeVal,
                'updated_by' => $actorId,
                'updated_at' => now(),
                'created_at' => $existing ? $existing->created_at : now(),
            ]
        );

        DB::table('module_user_access')->where('module_code', $code)->delete();

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $userIds), fn ($id) => $id > 0)));
        if (!empty($cleanIds)) {
            $now = now();
            $rows = array_map(fn ($uid) => [
                'module_code' => $code,
                'user_id' => $uid,
                'granted_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ], $cleanIds);

            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('module_user_access')->insert($chunk);
            }
        }

        self::clearCache($code);
    }

    public static function clearCache(?string $moduleCode = null): void
    {
        Cache::forget(self::RULES_CACHE_KEY);
        if ($moduleCode !== null) {
            Cache::forget(self::USERS_CACHE_PREFIX . strtolower(trim($moduleCode)));
        }
    }
}
