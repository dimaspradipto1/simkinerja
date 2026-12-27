<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ExternalApp extends Model
{
    protected $table = 'external_apps';

    protected $fillable = [
        'code',
        'name',
        'description',
        'url',
        'sso_callback_path',
        'sso_secret',
        'api_key',
        'default_parent_title',
        'icon',
        'icon_bg',
        'icon_color',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Ambil semua aplikasi eksternal aktif (dari DB jika tabel sudah dimigrasi, fallback ke config).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function getActiveApps(): Collection
    {
        if (Schema::hasTable('external_apps')) {
            return static::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (self $app) => $app->toIntegrationArray());
        }

        return collect(config('uis_integrations.apps', []))
            ->filter(fn ($app) => !empty($app['enabled']))
            ->map(function ($app, $code) {
                $app['code'] = $code;
                $app['is_active'] = true;
                return $app;
            })
            ->values();
    }

    /**
     * Cari 1 aplikasi eksternal berdasarkan kode unik (mis. 'mybaak', 'sihumas').
     *
     * @return array<string, mixed>|null
     */
    public static function findActiveByCode(string $code): ?array
    {
        $key = strtolower(trim($code));
        if ($key === '') {
            return null;
        }

        if (Schema::hasTable('external_apps')) {
            $app = static::where('code', $key)->where('is_active', true)->first();
            return $app ? $app->toIntegrationArray() : null;
        }

        $apps = config('uis_integrations.apps', []);
        if (!isset($apps[$key]) || empty($apps[$key]['enabled'])) {
            return null;
        }

        $cfg = $apps[$key];
        $cfg['code'] = $key;
        $cfg['is_active'] = true;
        return $cfg;
    }

    /**
     * @return array<string, mixed>
     */
    public function toIntegrationArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'url' => rtrim((string) $this->url, '/'),
            'sso_callback_path' => $this->sso_callback_path ?: '/sso/callback',
            'sso_secret' => (string) ($this->sso_secret ?? ''),
            'api_key' => (string) ($this->api_key ?? ''),
            'default_parent_title' => $this->default_parent_title ?: ('Layanan Operasional ' . $this->name),
            'icon' => $this->icon ?: 'bi-box-arrow-up-right',
            'icon_bg' => $this->icon_bg ?: '#e6f6ec',
            'icon_color' => $this->icon_color ?: '#046B26',
            'is_active' => (bool) $this->is_active,
        ];
    }
}
