<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Global Defaults for UIS Ecosystem SSO & API Integration
    |--------------------------------------------------------------------------
    */
    'sso_ttl_seconds' => (int) env('UIS_SSO_TTL_SECONDS', 60),
    'default_sso_secret' => env('UIS_SSO_SECRET', ''),
    'default_api_key' => env('UIS_INTEGRATION_API_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Registered External UIS Applications
    |--------------------------------------------------------------------------
    | Tambahkan aplikasi baru (mis. simawa, simpeg) cukup di array ini.
    | Setiap aplikasi otomatis mendapat:
    | - Route SSO Launcher: GET /sso/launch/{key}
    | - Endpoint Auto-Log Kinerja: POST /api/v1/integrations/kegiatan-harian
    | - Kartu shortcut di Portal Modul & 9-dot Module Switcher
    */
    'apps' => [
        'mybaak' => [
            'name' => 'MyBAAK',
            'description' => 'Layanan Akademik, KRS, Surat & Wisuda',
            'url' => rtrim((string) env('MYBAAK_URL', 'https://mybaak.uisbatam.com'), '/'),
            'sso_callback_path' => env('MYBAAK_SSO_CALLBACK', '/sso/callback'),
            'sso_secret' => env('MYBAAK_SSO_SECRET', env('UIS_SSO_SECRET', '')),
            'api_key' => env('MYBAAK_API_KEY', env('UIS_INTEGRATION_API_KEY', '')),
            'icon' => 'bi-mortarboard-fill',
            'icon_bg' => '#e0f2fe',
            'icon_color' => '#0369a1',
            'default_parent_title' => 'Layanan Operasional MyBAAK',
            'enabled' => filter_var(env('MYBAAK_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        ],
        'sihumas' => [
            'name' => 'SIHUMAS',
            'description' => 'Berita, Publikasi, Dokumentasi & Humas UIS',
            'url' => rtrim((string) env('SIHUMAS_URL', 'https://sihumas.uisbatam.com'), '/'),
            'sso_callback_path' => env('SIHUMAS_SSO_CALLBACK', '/sso/callback'),
            'sso_secret' => env('SIHUMAS_SSO_SECRET', env('UIS_SSO_SECRET', '')),
            'api_key' => env('SIHUMAS_API_KEY', env('UIS_INTEGRATION_API_KEY', '')),
            'icon' => 'bi-megaphone-fill',
            'icon_bg' => '#f3e8ff',
            'icon_color' => '#7c3aed',
            'default_parent_title' => 'Layanan Operasional SIHUMAS',
            'enabled' => filter_var(env('SIHUMAS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],
];
