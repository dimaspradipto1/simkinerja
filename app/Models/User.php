<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Traits\HasHierarchyTree;
use App\Models\Traits\HasRoleChecks;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoleChecks, HasHierarchyTree;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'foto',
        'nomor_wa',
        'password',
        'roles',
        'is_active',
        'nidn',
        'unit',
        'jabatan',
        'jabatan_kepanitiaan',
        'status',
        'supervisor_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'jabatan_kepanitiaan' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            if (empty(trim((string) $user->username))) {
                $user->username = self::generateUniqueUsername($user->name, $user->email);
            } else {
                $user->username = strtolower(trim($user->username));
            }
        });
    }

    /**
     * Bentuk dasar username bersih dari nama (tanpa gelar depan/belakang) atau prefix email.
     */
    public static function buildBaseUsername(?string $name, ?string $email = null): string
    {
        $raw = trim((string) $name);
        // Ambil bagian sebelum koma pertama (hilangkan gelar belakang seperti S.Kom., M.Kom, dll.)
        if (str_contains($raw, ',')) {
            $raw = trim(explode(',', $raw, 2)[0]);
        }

        // Hilangkan gelar depan umum (Prof., Dr., Ir., H., Hj., Drs., Dra., Ns., Apt.)
        $raw = preg_replace('/^(prof|dr|drs|dra|ir|h|hj|ns|apt|kh|ust)\.?\s+/i', '', $raw);
        $raw = preg_replace('/^(prof|dr|drs|dra|ir|h|hj|ns|apt|kh|ust)\.?\s+/i', '', $raw);

        // Bersihkan karakter selain huruf/angka/spasi, lalu gabungkan dengan titik
        $clean = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9\s]+/', ' ', $raw)));
        $parts = array_values(array_filter(explode(' ', $clean)));

        if (count($parts) >= 2) {
            $base = $parts[0] . '.' . $parts[1];
        } elseif (count($parts) === 1) {
            $base = $parts[0];
        } elseif (!empty($email) && str_contains($email, '@')) {
            $base = strtolower((string) preg_replace('/[^a-zA-Z0-9._-]+/', '', explode('@', $email, 2)[0]));
        } else {
            $base = 'user';
        }

        $base = trim($base, '._-');
        return $base !== '' ? substr($base, 0, 50) : 'user';
    }

    /**
     * Generate username unik di tabel users.
     */
    public static function generateUniqueUsername(?string $name, ?string $email = null, ?int $ignoreId = null): string
    {
        $base = self::buildBaseUsername($name, $email);
        $candidate = $base;
        $counter = 2;

        while (
            self::whereRaw('LOWER(username) = ?', [$candidate])
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base . $counter;
            $counter++;
        }

        return $candidate;
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->foto)) {
            $ver = substr(md5((string) $this->foto), 0, 8);
            if (is_file(public_path('storage/' . $this->foto))) {
                return asset('storage/' . $this->foto) . '?v=' . $ver;
            }
            if (\Illuminate\Support\Facades\Route::has('profile.avatar')) {
                return route('profile.avatar', ['user' => $this->id, 'v' => $ver]);
            }
            return asset('storage/' . $this->foto) . '?v=' . $ver;
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=046B26&color=ffffff&bold=true';
    }

    public function getJabatanAttribute($value): ?string
    {
        if ($value && preg_match('/\bICT\b/i', $value)) {
            return preg_replace('/\bICT\b/i', 'LPTI', $value);
        }
        return $value;
    }

    public function setJabatanAttribute($value): void
    {
        $this->attributes['jabatan'] = $value && preg_match('/\bICT\b/i', $value)
            ? preg_replace('/\bICT\b/i', 'LPTI', $value)
            : $value;
    }

    public function getUnitAttribute($value): ?string
    {
        if ($value && preg_match('/\bICT\b/i', $value)) {
            return preg_replace('/\bICT\b/i', 'LPTI', $value);
        }
        return $value;
    }

    public function setUnitAttribute($value): void
    {
        $this->attributes['unit'] = $value && preg_match('/\bICT\b/i', $value)
            ? preg_replace('/\bICT\b/i', 'LPTI', $value)
            : $value;
    }

    public function taggedRencanaKerjas()
    {
        return $this->belongsToMany(RencanaKerja::class, 'kegiatan_user', 'user_id', 'kegiatan_id')->withTimestamps();
    }

    public function taggedKepanitiaans()
    {
        return $this->belongsToMany(Kepanitiaan::class, 'kegiatan_user', 'user_id', 'kegiatan_id')->withTimestamps();
    }

    public function taggedKegiatans()
    {
        return $this->belongsToMany(Kegiatan::class, 'kegiatan_user', 'user_id', 'kegiatan_id')->withTimestamps();
    }

    public function taggedInsidentils()
    {
        return $this->belongsToMany(Insidentil::class, 'kegiatan_user', 'user_id', 'kegiatan_id')->withTimestamps();
    }

    /**
     * Cek apakah user (atasan) memiliki wewenang memvalidasi kegiatan tertentu.
     */
    public function canValidateTask(\App\Models\Kegiatan $kegiatan): bool
    {
        // 1. Pegawai TIDAK PERNAH bisa memvalidasi tugasnya sendiri (harus divalidasi oleh atasan)
        if ((int)$kegiatan->user_id === (int)$this->id) {
            return false;
        }

        // 2. Superadmin sejati dapat memvalidasi semua tugas
        if ($this->isSuperAdmin()) {
            return true;
        }

        // 3. Pimpinan Rektorat sah (Rektor & Wakil Rektor I, II, III)
        $isRealPimpinanRektorat = $this->hasAnyRole(['pimpinan rektorat', 'rektor', 'wakil rektor i', 'wakil rektor ii', 'wakil rektor iii'])
            || str_contains(strtoupper($this->jabatan ?? ''), 'REKTOR');
        if ($isRealPimpinanRektorat) {
            return true;
        }

        // 4. Pimpinan Unit sah (Kepala Biro, Kepala UPT/LPTI, Dekan, dll) untuk pegawai di unit yang sama
        $jabatanUpper = strtoupper($this->jabatan ?? '');
        $isPimpinanOfUnit = str_contains($jabatanUpper, 'KEPALA') 
            || str_contains($jabatanUpper, 'KA.') 
            || str_contains($jabatanUpper, 'DEKAN')
            || str_contains($jabatanUpper, 'DIREKTUR');

        $kegiatanOwner = $kegiatan->user;
        if ($isPimpinanOfUnit && !empty($this->unit) && $kegiatanOwner) {
            $uUnit = strtoupper($this->unit);
            $oUnit = strtoupper($kegiatanOwner->unit ?? '');
            if ($uUnit === $oUnit 
                || (str_contains($uUnit, 'LPTI') && str_contains($oUnit, 'LPTI')) 
                || (str_contains($uUnit, 'TEKNIK INFORMASI') && str_contains($oUnit, 'TEKNIK INFORMASI'))) {
                return true;
            }
        }

        // 5. Atasan langsung atau atasan berjenjang dalam hierarki OTK
        $subordinateIds = $this->getAllSubordinateIds();
        if (in_array((int)$kegiatan->user_id, array_map('intval', $subordinateIds), true)) {
            return true;
        }

        return false;
    }
}
