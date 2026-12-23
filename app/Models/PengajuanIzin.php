<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengajuanIzin extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_izins';

    protected $fillable = [
        'user_id',
        'supervisor_id',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_hari_kerja',
        'keterangan',
        'bukti_file',
        'status',
        'approved_by',
        'approved_at',
        'catatan_atasan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'approved_at' => 'datetime',
        'jumlah_hari_kerja' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Hitung jumlah hari kerja (Senin - Jumat) dalam rentang tanggal inklusif.
     */
    public static function hitungHariKerja(Carbon $start, Carbon $end): int
    {
        $count = 0;
        $cursor = $start->copy()->startOfDay();
        $last = $end->copy()->startOfDay();

        while ($cursor->lte($last)) {
            if (!$cursor->isWeekend()) {
                $count++;
            }
            $cursor->addDay();
        }

        return max(1, $count);
    }

    /**
     * Sinkronisasi pengajuan izin yang disetujui ke tabel absensi_kinerja_harians
     * hanya untuk hari kerja (Senin - Jumat).
     */
    public function syncToAbsensiHarian(): void
    {
        $cursor = $this->tanggal_mulai->copy()->startOfDay();
        $last = $this->tanggal_selesai->copy()->startOfDay();

        $statusAbsensi = match ($this->jenis) {
            'Sakit' => 'Sakit',
            'Dinas Luar' => 'Hadir',
            default => 'Izin', // Izin & Cuti
        };

        $catatanPrefix = '[' . $this->jenis . '] ';
        $catatanFull = $catatanPrefix . trim((string) $this->keterangan);

        while ($cursor->lte($last)) {
            if (!$cursor->isWeekend()) {
                $tglStr = $cursor->toDateString();

                $record = AbsensiKinerjaHarian::firstOrNew([
                    'user_id' => $this->user_id,
                    'tanggal' => $tglStr,
                ]);

                $record->status_datang = $statusAbsensi;
                $record->status_pulang = $statusAbsensi;

                if ($statusAbsensi === 'Hadir') {
                    $record->waktu_datang = $record->waktu_datang ?: '08:00';
                    $record->waktu_pulang = $record->waktu_pulang ?: '16:00';
                } else {
                    $record->waktu_datang = null;
                    $record->waktu_pulang = null;
                }

                $record->catatan = $catatanFull;
                if ($this->bukti_file) {
                    $record->bukti_izin = $this->bukti_file;
                }

                $record->save();
            }

            $cursor->addDay();
        }
    }
}
