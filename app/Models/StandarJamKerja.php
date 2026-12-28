<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class StandarJamKerja extends Model
{
    protected $table = 'standar_jam_kerjas';

    protected $fillable = [
        'source_app',
        'kode',
        'nama_tugas',
        'kata_kunci',
        'durasi_menit',
        'keterangan',
        'prioritas',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'durasi_menit' => 'integer',
        'prioritas' => 'integer',
        'is_active' => 'boolean',
    ];

    public const CACHE_KEY = 'uis_standar_jam_kerjas_v1';

    /**
     * Daftar standar beban kerja (ABK) bawaan UIS (jam kerja normal 14:00 - 20:00 / 6 jam per hari).
     */
    public static function defaultRows(): array
    {
        return [
            [
                'source_app' => 'sihumas',
                'kode' => 'desain_publikasi',
                'nama_tugas' => 'Desain & Publikasi',
                'kata_kunci' => 'desain dan publikasi,desain & publikasi',
                'durasi_menit' => 150,
                'keterangan' => 'Pembuatan desain grafis sekaligus penyusunan narasi & publikasi',
                'prioritas' => 10,
                'is_active' => true,
            ],
            [
                'source_app' => 'sihumas',
                'kode' => 'dokumentasi_publikasi',
                'nama_tugas' => 'Dokumentasi & Publikasi',
                'kata_kunci' => 'dokumentasi dan publikasi,dokumentasi & publikasi',
                'durasi_menit' => 120,
                'keterangan' => 'Liputan/foto kegiatan, sortir/edit foto, hingga unggah publikasi',
                'prioritas' => 20,
                'is_active' => true,
            ],
            [
                'source_app' => 'sihumas',
                'kode' => 'desain',
                'nama_tugas' => 'Desain Grafis / Visual',
                'kata_kunci' => 'desain,poster,spanduk,flyer,banner,backdrop',
                'durasi_menit' => 120,
                'keterangan' => 'Brief, perancangan desain, revisi, dan ekspor file final',
                'prioritas' => 30,
                'is_active' => true,
            ],
            [
                'source_app' => 'sihumas',
                'kode' => 'dokumentasi',
                'nama_tugas' => 'Dokumentasi (Liputan, Edit & Upload)',
                'kata_kunci' => 'dokumentasi,liputan,foto,video,fotografi',
                'durasi_menit' => 90,
                'keterangan' => 'Pengambilan foto/video di lokasi, sortir & editing, serta unggah dokumentasi',
                'prioritas' => 40,
                'is_active' => true,
            ],
            [
                'source_app' => 'sihumas',
                'kode' => 'publikasi',
                'nama_tugas' => 'Publikasi Berita / Medsos / Web',
                'kata_kunci' => 'publikasi,berita,medsos,website,artikel,caption',
                'durasi_menit' => 60,
                'keterangan' => 'Penyusunan teks/caption, verifikasi informasi, dan penayangan konten',
                'prioritas' => 50,
                'is_active' => true,
            ],
            [
                'source_app' => 'sihumas',
                'kode' => 'verifikasi',
                'nama_tugas' => 'Verifikasi & Penugasan',
                'kata_kunci' => 'verifikasi,penugasan,validasi',
                'durasi_menit' => 30,
                'keterangan' => 'Review pengajuan, penunjukan PIC, dan validasi hasil laporan',
                'prioritas' => 60,
                'is_active' => true,
            ],
            [
                'source_app' => 'umum',
                'kode' => 'lainnya',
                'nama_tugas' => 'Tugas Integrasi Lainnya (Default)',
                'kata_kunci' => '*',
                'durasi_menit' => 60,
                'keterangan' => 'Standar default jika tugas belum cocok dengan kategori di atas',
                'prioritas' => 999,
                'is_active' => true,
            ],
        ];
    }

    public static function tableReady(): bool
    {
        try {
            return Schema::hasTable('standar_jam_kerjas');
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
                self::query()->firstOrCreate(
                    ['source_app' => $row['source_app'], 'kode' => $row['kode']],
                    $row
                );
            }
            self::clearCache();
        }
    }

    public static function getCachedAll()
    {
        if (!self::tableReady()) {
            return collect(self::defaultRows())->map(fn ($r) => (object) $r);
        }

        return Cache::remember(self::CACHE_KEY, 3600, function () {
            self::ensureDefaultsExist();
            return self::query()
                ->orderBy('prioritas')
                ->orderBy('id')
                ->get();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Tentukan durasi standar (menit) berdasarkan uraian tugas & aplikasi sumber.
     */
    public static function resolveMinutesForTask(string $uraian, string $sourceApp = 'sihumas'): int
    {
        $uraianLower = mb_strtolower(trim($uraian));
        $sourceLower = mb_strtolower(trim($sourceApp));

        $standards = self::getCachedAll()->filter(fn ($s) => (bool) ($s->is_active ?? true));

        // 1. Cek standar khusus source_app (dan umum) berdasarkan prioritas (terkecil = paling spesifik)
        $ordered = $standards
            ->filter(fn ($s) => in_array(mb_strtolower((string) $s->source_app), [$sourceLower, 'umum'], true))
            ->sortBy('prioritas');

        $fallbackMinutes = 60;

        foreach ($ordered as $std) {
            $keywordsRaw = trim((string) ($std->kata_kunci ?? ''));
            if ($keywordsRaw === '*' || $std->kode === 'lainnya') {
                $fallbackMinutes = max(5, (int) $std->durasi_menit);
                continue;
            }
            if ($keywordsRaw === '') {
                continue;
            }

            $keywords = array_filter(array_map(fn ($k) => mb_strtolower(trim($k)), explode(',', $keywordsRaw)));
            foreach ($keywords as $kw) {
                if ($kw !== '' && str_contains($uraianLower, $kw)) {
                    return max(5, (int) $std->durasi_menit);
                }
            }
        }

        return $fallbackMinutes;
    }
}
