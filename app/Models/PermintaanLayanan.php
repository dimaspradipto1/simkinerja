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
