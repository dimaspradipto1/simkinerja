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
        'requester_unit',
        'target_user_id',
        'kategori_layanan',
        'judul',
        'deskripsi',
        'lokasi',
        'prioritas',
        'status',
        'kegiatan_id',
        'catatan_penyelesaian',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public const KATEGORI_LIST = [
        'Troubleshooting & Perangkat' => 'Laptop, PC, Printer, Monitor, Proyektor',
        'Infrastruktur & Jaringan' => 'WiFi, Internet, LAN, Router, Access Point',
        'Layanan Aplikasi & Sistem' => 'SIM Kinerja, Akun, Software Kampus',
        'Layanan Support Lainnya' => 'Bantuan teknis atau dukungan unit lainnya',
    ];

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
        $prefix = 'LYN-' . now()->format('Ym') . '-';
        $last = self::where('kode_tiket', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('kode_tiket');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', (string) $last, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id');
    }
}
