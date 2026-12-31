<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Kegiatan extends Model
{
    use HasFactory;

    protected $table = 'kegiatans';

    protected $fillable = [
        'parent_id',
        'is_pinned',
        'user_id',
        'periode_akademik_id',
        'jenis_kepanitiaan_id',
        'sk_kepanitiaan_id',
        'tingkat_kepanitiaan',
        'unit_pelaksana',
        'kategori',
        'source_type',
        'source_id',
        'uraian_tugas',
        'hari',
        'estimasi_jam_mulai',
        'estimasi_jam_selesai',
        'estimasi_tanggal_mulai',
        'estimasi_tanggal_selesai',
        'estimasi_durasi_hari',
        'estimasi_durasi_jam',
        'estimasi_tanggal_selesai_awal',
        'estimasi_jam_selesai_awal',
        'waktu_mulai',
        'waktu_selesai',
        'tanggal_mulai',
        'tanggal_selesai',
        'file',
        'url_external',
        'hasil_kerja',
        'rencana_tindak_lanjut',
        'saran_pimpinan',
        'status',
        'alasan_pause',
        'last_started_at',
        'durasi_detik',
        'is_durasi_manual',
        'is_paused',
        'paused_at',
        'total_paused_seconds',
        'estimasi_unlock_reason',
        'estimasi_unlock_requested_at',
        'estimasi_unlock_approved_at',
        'reopen_reason',
        'reopen_requested_at',
        'reopened_at',
        'reopened_by',
        'validated_at',
        'validated_by',
        'catatan_validasi',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'estimasi_durasi_hari' => 'integer',
        'estimasi_durasi_jam' => 'integer',
        'last_started_at' => 'datetime',
        'reopened_at' => 'datetime',
        'reopen_requested_at' => 'datetime',
        'estimasi_unlock_requested_at' => 'datetime',
        'estimasi_unlock_approved_at' => 'datetime',
        'validated_at' => 'datetime',
        'is_paused' => 'boolean',
    ];

    /**
     * Use base Kegiatan morph class for all subclasses (STI)
     */
    public function getMorphClass()
    {
        return Kegiatan::class;
    }

    public static function boot(): void
    {
        parent::boot();

        static::saving(function ($kegiatan) {
            // Hilangkan seluruh tag HTML & entitas pada uraian_tugas agar data tersimpan bersih (plain text)
            if (is_string($kegiatan->uraian_tugas) && $kegiatan->uraian_tugas !== '') {
                $cleanUraian = str_replace(['</p>', '</div>', '</li>', '<br>', '<br/>', '<br />'], ' ', $kegiatan->uraian_tugas);
                $cleanUraian = html_entity_decode(strip_tags($cleanUraian), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $cleanUraian = str_replace(["\xc2\xa0", '&nbsp;', '&ndash;', '&mdash;'], [' ', ' ', '–', '—'], $cleanUraian);
                $kegiatan->uraian_tugas = trim(preg_replace('/\s+/u', ' ', $cleanUraian));
            }

            // Auto-calculate estimasi durasi jika tidak diisi tapi rentang tanggal & jam tersedia
            $hasDurasi = (!is_null($kegiatan->estimasi_durasi_hari) && (int)$kegiatan->estimasi_durasi_hari > 0) ||
                         (!is_null($kegiatan->estimasi_durasi_jam) && (int)$kegiatan->estimasi_durasi_jam > 0);

            if (!$hasDurasi && !empty($kegiatan->estimasi_tanggal_mulai) && !empty($kegiatan->estimasi_tanggal_selesai)) {
                try {
                    $jamMulai = $kegiatan->estimasi_jam_mulai;
                    $jamSelesai = $kegiatan->estimasi_jam_selesai;

                    if (empty($jamMulai) && empty($jamSelesai)) {
                        $sDate = \Carbon\Carbon::parse($kegiatan->estimasi_tanggal_mulai)->startOfDay();
                        $eDate = \Carbon\Carbon::parse($kegiatan->estimasi_tanggal_selesai)->startOfDay();
                        if ($eDate->gte($sDate)) {
                            $diffDays = (int) $sDate->diffInDays($eDate);
                            $kegiatan->estimasi_durasi_hari = ($diffDays === 0) ? 1 : $diffDays;
                            $kegiatan->estimasi_durasi_jam = 0;
                        }
                    } else {
                        $sStr = $kegiatan->estimasi_tanggal_mulai . ' ' . ($jamMulai ?: '08:00:00');
                        $eStr = $kegiatan->estimasi_tanggal_selesai . ' ' . ($jamSelesai ?: ($jamMulai ?: '08:00:00'));
                        $start = \Carbon\Carbon::parse($sStr);
                        $end = \Carbon\Carbon::parse($eStr);
                        if ($end->gte($start)) {
                            $totalMinutes = $start->diffInMinutes($end);
                            $hari = intdiv($totalMinutes, 1440);
                            $jam = (int) round(($totalMinutes % 1440) / 60);
                            if ($jam >= 24) {
                                $hari += 1;
                                $jam = 0;
                            }
                            $kegiatan->estimasi_durasi_hari = $hari;
                            $kegiatan->estimasi_durasi_jam = $jam;
                        }
                    }
                } catch (\Throwable $e) {
                    // Ignore parsing error
                }
            } elseif ($hasDurasi && !empty($kegiatan->estimasi_tanggal_mulai) && empty($kegiatan->estimasi_tanggal_selesai)) {
                try {
                    $start = \Carbon\Carbon::parse($kegiatan->estimasi_tanggal_mulai . ' ' . ($kegiatan->estimasi_jam_mulai ?: '08:00:00'));
                    $end = (clone $start)->addDays((int)($kegiatan->estimasi_durasi_hari ?? 0))->addHours((int)($kegiatan->estimasi_durasi_jam ?? 0));
                    $kegiatan->estimasi_tanggal_selesai = $end->format('Y-m-d');
                    if (empty($kegiatan->estimasi_jam_selesai)) {
                        $kegiatan->estimasi_jam_selesai = $end->format('H:i:s');
                    }
                } catch (\Throwable $e) {
                    // Ignore
                }
            }
        });

        static::saved(function ($kegiatan) {
            if (in_array($kegiatan->kategori, ['Rencana Kerja', 'Rutinitas', 'Kepanitiaan', 'Insidentil'], true)) {
                \App\Helpers\AbsensiKinerjaHelper::syncTaskKeterangan($kegiatan);
            }
        });

        static::deleting(function ($kegiatan) {
            if (in_array($kegiatan->kategori, ['Rencana Kerja', 'Rutinitas', 'Kepanitiaan', 'Insidentil'], true)) {
                \App\Helpers\AbsensiKinerjaHelper::removeTaskKeterangan(
                    (int) $kegiatan->id,
                    match ($kegiatan->kategori) {
                        'Rencana Kerja', 'Rutinitas' => 'rencana_kerja',
                        'Kepanitiaan' => 'kepanitiaan',
                        'Insidentil' => 'insidentil',
                    }
                );
            }

            // 1. Delete uploaded file
            if ($kegiatan->file && Storage::disk('public')->exists($kegiatan->file)) {
                Storage::disk('public')->delete($kegiatan->file);
            }

            // 2. Detach tagged users
            if (method_exists($kegiatan, 'taggedUsers')) {
                $kegiatan->taggedUsers()->detach();
            }

            // 3. Delete polymorphic milestones
            if (method_exists($kegiatan, 'milestones')) {
                $kegiatan->milestones()->delete();
            }

            // 4. Cascade delete Kepanitiaan sessions and attendance records if any
            if (method_exists($kegiatan, 'sesiAbsensis')) {
                foreach ($kegiatan->sesiAbsensis as $sesi) {
                    foreach ($sesi->presensis as $presensi) {
                        if ($presensi->bukti_izin && Storage::disk('public')->exists($presensi->bukti_izin)) {
                            Storage::disk('public')->delete($presensi->bukti_izin);
                        }
                        $presensi->delete();
                    }
                    $sesi->delete();
                }
            }
        });
    }

    /**
     * Backward-compatible no-op for sync methods.
     */
    public function syncToKegiatan(): self
    {
        return $this;
    }

    public function syncToSource(): void
    {
        // No-op: Data is directly stored in the unified kegiatans table
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function subKegiatans()
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('estimasi_tanggal_mulai', 'asc')
            ->orderBy('id', 'asc');
    }

    public function getSubProgressAttribute(): array
    {
        $subs = $this->relationLoaded('subKegiatans') ? $this->subKegiatans : $this->subKegiatans()->get(['id', 'status']);
        $total = $subs->count();
        $done = $subs->filter(fn ($s) => in_array($s->status, ['Selesai', 'Disetujui', 'Menunggu Validasi', 'Menunggu'], true))->count();
        $percent = $total > 0 ? (int) round(($done / $total) * 100) : 0;

        return [
            'total' => $total,
            'done' => $done,
            'percent' => $percent,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function periodeAkademik()
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_akademik_id');
    }

    public function taggedUsers()
    {
        return $this->belongsToMany(User::class, 'kegiatan_user', 'kegiatan_id', 'user_id')->withTimestamps();
    }

    public function milestones()
    {
        return $this->hasMany(Milestone::class, 'milestonable_id')
            ->whereIn('milestonable_type', [
                \App\Models\Kegiatan::class,
                \App\Models\RencanaKerja::class,
                'kegiatan',
                'rencana_kerja'
            ])
            ->orderBy('id', 'asc');
    }

    public function sesiAbsensis()
    {
        return $this->hasMany(KepanitiaanSesiAbsensi::class, 'kepanitiaan_id');
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function isPendingValidation(): bool
    {
        return $this->status === 'Menunggu Validasi';
    }

    public function isApproved(): bool
    {
        return in_array($this->status, ['Disetujui', 'Selesai']);
    }

    public function isNeedRevision(): bool
    {
        return $this->status === 'Perlu Revisi';
    }

    /**
     * Otomatis menghentikan tugas (Rencana Kerja / Rutinitas, Kepanitiaan, Insidentil)
     * yang sedang berjalan, proses, atau di-pause jika telah mencapai atau melewati batas target estimasi waktu selesai.
     */
    public static function autoStopExpiredTasks(): void
    {
        $now = \Carbon\Carbon::now();
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        // Cari tugas yang sedang berjalan/proses/pause yang telah melewati estimasi waktu selesai
        $expiredTasks = self::withoutGlobalScopes()
            ->whereIn('status', ['Berjalan', 'Proses', 'Di-pause'])
            ->whereNotNull('estimasi_tanggal_selesai')
            ->where(function ($q) use ($today, $currentTime) {
                $q->where('estimasi_tanggal_selesai', '<', $today)
                  ->orWhere(function ($sub) use ($today, $currentTime) {
                      $sub->where('estimasi_tanggal_selesai', $today)
                          ->whereNotNull('estimasi_jam_selesai')
                          ->where('estimasi_jam_selesai', '<=', $currentTime);
                  });
            })
            ->with(['user', 'milestones'])
            ->get();

        foreach ($expiredTasks as $task) {
            $endTime = $task->estimasi_jam_selesai ?: '23:59:59';
            $endDate = $task->estimasi_tanggal_selesai ?: $today;
            $estimasiEnd = \Carbon\Carbon::parse($endDate . ' ' . $endTime);

            // Tentukan status akhir
            $targetStatus = 'Menunggu Validasi';
            $validatedAt = null;
            $validatedBy = null;

            if ($task->kategori === 'Kepanitiaan') {
                $targetStatus = 'Selesai';
            } else {
                $u = $task->user;
                if ($u && ($u->isSuperAdmin() || ($u->isPimpinanRektorat() && !$u->supervisor_id))) {
                    $targetStatus = 'Disetujui';
                    $validatedAt = $estimasiEnd;
                    $validatedBy = $u->id;
                }
            }

            // Hitung durasi akumulasi hingga batas target estimasiEnd
            $durasiDetik = (int) ($task->durasi_detik ?? 0);
            if ($task->status === 'Berjalan' && $task->last_started_at) {
                $startCarbon = \Carbon\Carbon::parse($task->last_started_at);
                $endCarbon = $now->lt($estimasiEnd) ? $now : $estimasiEnd;
                if ($endCarbon->gt($startCarbon)) {
                    $durasiDetik += (int) abs($endCarbon->diffInSeconds($startCarbon));
                }
            } elseif ($durasiDetik <= 0 && !empty($task->waktu_mulai) && $task->waktu_mulai !== '00:00:00') {
                $tglM = !empty($task->tanggal_mulai) ? $task->tanggal_mulai : $endDate;
                $startTs = strtotime($tglM . ' ' . $task->waktu_mulai);
                $endTs = $estimasiEnd->timestamp;
                if ($startTs && $endTs > $startTs) {
                    $durasiDetik = $endTs - $startTs;
                }
            }

            $updateData = [
                'status' => $targetStatus,
                'waktu_selesai' => $task->waktu_selesai ?: substr($endTime, 0, 8),
                'tanggal_selesai' => $task->tanggal_selesai ?: $endDate,
                'durasi_detik' => max(0, $durasiDetik),
                'last_started_at' => null,
                'validated_at' => $validatedAt,
                'validated_by' => $validatedBy,
                'estimasi_unlock_reason' => null,
                'estimasi_unlock_requested_at' => null,
            ];

            if (empty($task->waktu_mulai) || $task->waktu_mulai === '00:00:00') {
                $updateData['waktu_mulai'] = $task->estimasi_jam_mulai ?: '08:00:00';
                $updateData['tanggal_mulai'] = $task->estimasi_tanggal_mulai ?: $endDate;
            }

            $task->update($updateData);

            // Selesaikan milestones aktif
            if ($task->milestones && $task->milestones->isNotEmpty()) {
                $task->milestones()->whereIn('status', ['Berjalan', 'Proses', 'Di-pause'])->update([
                    'status' => 'Selesai',
                    'waktu_selesai' => $estimasiEnd,
                    'durasi_detik' => max(0, $durasiDetik),
                    'last_started_at' => null,
                ]);
            }
        }
    }

    /**
     * Format uraian tugas agar tiket Permintaan Layanan tampil terstruktur per baris
     * (Judul + Tag Jenis di baris atas, Lokasi & Pemohon di baris terpisah yang mudah dibaca).
     */
    public static function formatUraianHtml(?string $uraian, ?string $sourceType = null): string
    {
        $raw = trim((string) $uraian);
        if ($raw === '') {
            return '';
        }

        $isLayanan = str_starts_with((string) $sourceType, 'layanan:')
            || (str_starts_with($raw, '[') && (str_contains($raw, 'Pemohon:') || str_contains($raw, "\n")));

        if (!$isLayanan) {
            return nl2br(e($raw));
        }

        $jenis = null;
        $body = $raw;
        if (preg_match('/^\[([^\]]+)\]\s*(.+)$/s', $raw, $m)) {
            $jenis = trim($m[1]);
            $body = trim($m[2]);
        }

        $metaLines = [];
        if (str_contains($body, "\n")) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $body)), fn ($l) => $l !== ''));
            $judul = array_shift($lines) ?? $body;
            foreach ($lines as $ln) {
                $metaLines[] = $ln;
            }
        } elseif (str_contains($body, '|')) {
            $parts = array_values(array_filter(array_map('trim', explode('|', $body)), fn ($p) => $p !== ''));
            $judul = array_shift($parts) ?? $body;
            if (preg_match('/^(.+?)\s*\(([^()]+)\)$/', $judul, $lm)) {
                $judul = trim($lm[1]);
                $metaLines[] = 'Lokasi: ' . trim($lm[2]);
            }
            foreach ($parts as $pt) {
                $metaLines[] = $pt;
            }
        } else {
            $judul = $body;
        }

        $html = '<div>';
        if ($jenis) {
            $html .= '<span class="badge rounded-2 me-1.5" style="background-color:#E8F5EC;color:#046B26;border:1px solid #bbf7d0;font-size:0.70rem;font-weight:700;vertical-align:middle;">'
                . e($jenis)
                . '</span>';
        }
        $html .= '<span>' . e($judul) . '</span>';
        $html .= '</div>';

        if (!empty($metaLines)) {
            $html .= '<div class="d-flex flex-column gap-0.5 mt-1 pt-1 border-top" style="border-color:#e2e8f0 !important;font-size:0.76rem;font-weight:500;color:#475569;line-height:1.45;">';
            foreach ($metaLines as $line) {
                $icon = 'bi-dot';
                if (stripos($line, 'Lokasi:') === 0) {
                    $icon = 'bi-geo-alt';
                } elseif (stripos($line, 'Pemohon:') === 0) {
                    $icon = 'bi-person';
                }
                $html .= '<div class="d-flex align-items-start gap-1">'
                    . '<i class="bi ' . $icon . ' text-muted flex-shrink-0" style="font-size:0.76rem;margin-top:1px;"></i>'
                    . '<span>' . e($line) . '</span>'
                    . '</div>';
            }
            $html .= '</div>';
        }

        return $html;
    }
}
