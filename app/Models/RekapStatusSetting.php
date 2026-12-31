<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class RekapStatusSetting extends Model
{
    protected $table = 'rekap_status_settings';

    protected $fillable = [
        'code',
        'label',
        'rekomendasi',
        'min_rasio_total',
        'min_rasio_rutinitas',
        'badge_style',
        'sort_order',
        'updated_by',
    ];

    protected $casts = [
        'min_rasio_total' => 'float',
        'min_rasio_rutinitas' => 'float',
        'sort_order' => 'integer',
    ];

    public const CACHE_KEY = 'uis_rekap_status_settings_v1';

    public static function defaultRows(): array
    {
        return [
            [
                'code' => 'overload_kritis',
                'label' => 'Overload Kritis (Struktural)',
                'rekomendasi' => 'Beban rutinitas melampaui kapasitas, perlu evaluasi penambahan staf atau penyesuaian formasi unit.',
                'min_rasio_total' => 120.0,
                'min_rasio_rutinitas' => 100.0,
                'badge_style' => 'danger',
                'sort_order' => 10,
            ],
            [
                'code' => 'overload_ringan',
                'label' => 'Overload Ringan (Struktural)',
                'rekomendasi' => 'Redistribusi sebagian beban kerja ke rekan satu unit yang masih longgar.',
                'min_rasio_total' => 100.0,
                'min_rasio_rutinitas' => 85.0,
                'badge_style' => 'warning',
                'sort_order' => 20,
            ],
            [
                'code' => 'overload_temporer',
                'label' => 'Overload Temporer',
                'rekomendasi' => 'Lonjakan beban berasal dari kepanitiaan atau insidentil sehingga belum perlu merekrut staf tetap.',
                'min_rasio_total' => 100.0,
                'min_rasio_rutinitas' => 0.0,
                'badge_style' => 'info',
                'sort_order' => 30,
            ],
            [
                'code' => 'ideal',
                'label' => 'Sesuai Target (Ideal)',
                'rekomendasi' => 'Beban kerja sudah proporsional dan sehat, silakan dipertahankan.',
                'min_rasio_total' => 70.0,
                'min_rasio_rutinitas' => 0.0,
                'badge_style' => 'success',
                'sort_order' => 40,
            ],
            [
                'code' => 'underload',
                'label' => 'Underload',
                'rekomendasi' => 'Kapasitas kerja masih longgar dan dapat menerima redistribusi tugas.',
                'min_rasio_total' => 0.0,
                'min_rasio_rutinitas' => 0.0,
                'badge_style' => 'muted',
                'sort_order' => 50,
            ],
        ];
    }

    public static function tableReady(): bool
    {
        try {
            return Schema::hasTable('rekap_status_settings');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function ensureDefaultsExist(): void
    {
        if (!self::tableReady()) {
            return;
        }

        if (self::query()->count() === 0) {
            foreach (self::defaultRows() as $row) {
                self::query()->firstOrCreate(['code' => $row['code']], $row);
            }
            self::clearCache();
        }
    }

    /**
     * @return Collection<string, object>
     */
    public static function getCachedMap(): Collection
    {
        if (!self::tableReady()) {
            return collect(self::defaultRows())->map(fn ($r) => (object) $r)->keyBy('code');
        }

        return Cache::remember(self::CACHE_KEY, 3600, function () {
            self::ensureDefaultsExist();
            return self::query()->orderBy('sort_order')->get()->keyBy('code');
        });
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function badgeClassFor(string $style): string
    {
        return match ($style) {
            'danger' => 'abk-badge-danger',
            'warning' => 'abk-badge-warning',
            'info' => 'abk-badge-info',
            'success' => 'abk-badge-success',
            default => 'abk-badge-muted',
        };
    }

    public static function diagnose(float $rasioTotal, float $rasioRutinitas): array
    {
        $map = self::getCachedMap();

        $kritis = $map->get('overload_kritis');
        if ($kritis && $rasioTotal > (float) $kritis->min_rasio_total && $rasioRutinitas > (float) $kritis->min_rasio_rutinitas) {
            return [
                'code' => 'overload_kritis',
                'label' => (string) $kritis->label,
                'rekomendasi' => (string) $kritis->rekomendasi,
                'badge_class' => self::badgeClassFor((string) ($kritis->badge_style ?? 'danger')),
            ];
        }

        $ringan = $map->get('overload_ringan');
        if ($ringan && $rasioTotal > (float) $ringan->min_rasio_total && $rasioRutinitas > (float) $ringan->min_rasio_rutinitas) {
            return [
                'code' => 'overload_ringan',
                'label' => (string) $ringan->label,
                'rekomendasi' => (string) $ringan->rekomendasi,
                'badge_class' => self::badgeClassFor((string) ($ringan->badge_style ?? 'warning')),
            ];
        }

        $temporer = $map->get('overload_temporer');
        if ($temporer && $rasioTotal > (float) $temporer->min_rasio_total) {
            return [
                'code' => 'overload_temporer',
                'label' => (string) $temporer->label,
                'rekomendasi' => (string) $temporer->rekomendasi,
                'badge_class' => self::badgeClassFor((string) ($temporer->badge_style ?? 'info')),
            ];
        }

        $ideal = $map->get('ideal');
        if ($ideal && $rasioTotal >= (float) $ideal->min_rasio_total) {
            return [
                'code' => 'ideal',
                'label' => (string) $ideal->label,
                'rekomendasi' => (string) $ideal->rekomendasi,
                'badge_class' => self::badgeClassFor((string) ($ideal->badge_style ?? 'success')),
            ];
        }

        $under = $map->get('underload');
        return [
            'code' => 'underload',
            'label' => (string) ($under->label ?? 'Underload'),
            'rekomendasi' => (string) ($under->rekomendasi ?? 'Kapasitas kerja masih longgar dan dapat menerima redistribusi tugas.'),
            'badge_class' => self::badgeClassFor((string) ($under->badge_style ?? 'muted')),
        ];
    }
}
