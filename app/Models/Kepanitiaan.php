<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Kepanitiaan extends Kegiatan
{
    protected $table = 'kegiatans';

    protected static function booted(): void
    {
        static::addGlobalScope('kategori', function (Builder $builder) {
            $builder->where('kegiatans.kategori', 'Kepanitiaan');
        });

        static::creating(function ($model) {
            if (empty($model->kategori)) {
                $model->kategori = 'Kepanitiaan';
            }
        });
    }

    /**
     * Otomatis menghentikan tugas kepanitiaan yang telah melewati estimasi waktu selesai.
     */
    public static function autoStopExpiredTasks(): void
    {
        Kegiatan::autoStopExpiredTasks();
    }

    public function jenisKepanitiaan()
    {
        return $this->belongsTo(JenisKepanitiaan::class, 'jenis_kepanitiaan_id');
    }

    public function skKepanitiaan()
    {
        return $this->belongsTo(SkKepanitiaan::class, 'sk_kepanitiaan_id');
    }

    public function lpjs()
    {
        return $this->hasMany(Lpj::class, 'kepanitiaan_id');
    }

    /**
     * Ambil daftar personel SK yang terhubung (dari hasil ekstraksi SK).
     *
     * @return \Illuminate\Support\Collection
     */
    public function getSkMembersAttribute()
    {
        $sk = $this->skKepanitiaan;
        if (!$sk || !is_array($sk->hasil_ekstraksi)) {
            return collect();
        }
        return collect($sk->hasil_ekstraksi);
    }

    /**
     * Deteksi peran (tier) user pada kepanitiaan ini berdasarkan posisi di SK atau status Admin.
     * Return: 'admin' | 'pimpinan' | 'pengelola' | 'bendahara_koordinator' | 'anggota' | 'none'
     */
    public function resolveUserRoleTier(?User $user): string
    {
        if (!$user) {
            return 'none';
        }
        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return 'admin';
        }

        $posisi = $this->getUserSkPosition($user);
        if (!$posisi) {
            // Fallback: cek apakah user pembuat kepanitiaan
            if ((int) $this->user_id === (int) $user->id) {
                return 'pengelola';
            }
            if ($user->isPimpinanRektorat() || $user->isPimpinanUnit()) {
                return 'pimpinan';
            }
            return 'none';
        }

        $posLower = strtolower($posisi);

        // 1. Ketua / Wakil Ketua / Sekretaris Panitia -> Pengelola operasional (bisa buat sesi, QR, rekap, upload LPJ)
        if (
            str_contains($posLower, 'ketua') ||
            str_contains($posLower, 'sekretaris')
        ) {
            return 'pengelola';
        }

        // 2. Penanggung Jawab / Pengarah / Pembina / Pelindung -> Pimpinan (monitoring & validasi LPJ)
        if (
            str_contains($posLower, 'penanggung jawab') ||
            str_contains($posLower, 'pengarah') ||
            str_contains($posLower, 'pembina') ||
            str_contains($posLower, 'pelindung')
        ) {
            return 'pimpinan';
        }

        // 3. Bendahara / Koordinator Seksi -> Bendahara & Koordinator (lihat rekap & upload lampiran/draft LPJ)
        if (
            str_contains($posLower, 'bendahara') ||
            str_contains($posLower, 'koordinator')
        ) {
            return 'bendahara_koordinator';
        }

        // 4. Anggota / Seksi Biasa
        return 'anggota';
    }

    /**
     * Ambil nama jabatan/posisi user pada SK kepanitiaan ini.
     */
    public function getUserSkPosition(?User $user): ?string
    {
        if (!$user) {
            return null;
        }

        $sk = $this->skKepanitiaan;
        if ($sk && is_array($sk->hasil_ekstraksi)) {
            foreach ($sk->hasil_ekstraksi as $member) {
                if (!empty($member['user_id']) && (int) $member['user_id'] === (int) $user->id) {
                    return $member['posisi'] ?? 'Anggota';
                }
            }
        }

        // Fallback ke jabatan_kepanitiaan user yang cocok namanya
        if (is_array($user->jabatan_kepanitiaan)) {
            $targetName = strtolower(trim($this->uraian_tugas ?? ''));
            foreach ($user->jabatan_kepanitiaan as $item) {
                $itemNama = strtolower(trim($item['nama'] ?? ''));
                if ($itemNama !== '' && $targetName !== '' && (str_contains($targetName, $itemNama) || str_contains($itemNama, $targetName))) {
                    return $item['jabatan'] ?? 'Anggota';
                }
            }
        }

        return null;
    }

    public function canManageSessions(?User $user): bool
    {
        return in_array($this->resolveUserRoleTier($user), ['admin', 'pengelola'], true);
    }

    public function canUploadLpj(?User $user): bool
    {
        return in_array($this->resolveUserRoleTier($user), ['admin', 'pengelola', 'bendahara_koordinator'], true);
    }

    public function canValidateLpj(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if ($user->isAdmin() || $user->isSuperAdmin() || $user->isTimEvaluasi()) {
            return true;
        }
        return $this->resolveUserRoleTier($user) === 'pimpinan';
    }

    public function canViewFullRecap(?User $user): bool
    {
        return in_array($this->resolveUserRoleTier($user), ['admin', 'pimpinan', 'pengelola', 'bendahara_koordinator'], true);
    }

    /**
     * Status tahap kepanitiaan otomatis: 'Persiapan' | 'Berjalan' | 'Menunggu LPJ' | 'Selesai'
     */
    public function getTahapLabelAttribute(): string
    {
        $approvedLpj = $this->lpjs->firstWhere('status_validasi', 'Disetujui');
        if ($approvedLpj || $this->status === 'Selesai') {
            return 'Selesai';
        }
        if ($this->lpjs->isNotEmpty()) {
            return 'Validasi LPJ';
        }
        if ($this->sesiAbsensis->isNotEmpty()) {
            return 'Pelaksanaan';
        }
        return 'Persiapan';
    }
}
