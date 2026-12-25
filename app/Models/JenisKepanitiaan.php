<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JenisKepanitiaan extends Model
{
    use HasFactory;

    protected $table = 'jenis_kepanitiaans';

    protected $fillable = [
        'kode',
        'nama',
        'siklus',
        'tingkat_default',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    public function kepanitiaans()
    {
        return $this->hasMany(Kepanitiaan::class, 'jenis_kepanitiaan_id');
    }

    public function getSiklusLabelAttribute(): string
    {
        return $this->siklus === 'tahunan' ? 'Tahunan / Seremonial' : 'Per Semester (Gasal/Genap)';
    }
}
