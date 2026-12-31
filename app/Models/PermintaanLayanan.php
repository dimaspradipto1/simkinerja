<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PermintaanLayanan extends Model
{
    protected $table = 'permintaan_layanans';

    protected $fillable = [
        'kode_tiket',
        'requester_id',
        'assignee_id',
        'kegiatan_id',
        'jenis_layanan',
        'judul',
        'deskripsi',
        'lokasi',
        'prioritas',
        'warna_tiket',
        'lampiran',
        'status',
        'started_at',
        'completed_at',
        'catatan_penyelesaian',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public const JENIS_OPTIONS = [
        'Troubleshooting' => 'Troubleshooting (PC, Laptop, Printer, Proyektor)',
        'Jaringan & Internet' => 'Jaringan & Internet (WiFi, LAN, Router)',
        'Aplikasi & Akun' => 'Aplikasi, Email & Akun Sistem',
        'Layanan Teknis Lainnya' => 'Layanan Teknis Lainnya',
    ];

    public const COLOR_PALETTE = [
        '#046B26' => 'Hijau UIS',
        '#FED802' => 'Kuning UIS',
        '#dc2626' => 'Merah',
        '#2563eb' => 'Biru',
        '#0d9488' => 'Teal',
        '#ea580c' => 'Oranye',
        '#475569' => 'Abu Slate',
    ];

    public function getEffectiveColorAttribute(): string
    {
        if (!empty($this->warna_tiket) && preg_match('/^#[0-9a-fA-F]{6}$/', $this->warna_tiket)) {
            return $this->warna_tiket;
        }
        if (in_array($this->prioritas, ['Tinggi', 'Mendesak'], true)) {
            return '#dc2626';
        }
        if ($this->prioritas === 'Sedang') {
            return '#FED802';
        }
        return '#046B26';
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id');
    }

    public static function tableReady(): bool
    {
        try {
            return Schema::hasTable('permintaan_layanans');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function generateKodeTiket(): string
    {
        $prefix = 'LYN-' . now()->format('ymd') . '-';
        $count = self::where('kode_tiket', 'like', $prefix . '%')->count() + 1;
        return $prefix . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
    }

    public static function countPendingForUser(?User $user): int
    {
        if (!$user || !self::tableReady()) {
            return 0;
        }
        return self::where('assignee_id', $user->id)
            ->whereIn('status', ['Menunggu', 'Sedang Ditangani'])
            ->count();
    }
}
