<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Master 14 Jenis Kepanitiaan Universitas Ibnu Sina
        if (!Schema::hasTable('jenis_kepanitiaans')) {
            Schema::create('jenis_kepanitiaans', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 50)->unique();
                $table->string('nama', 150);
                $table->enum('siklus', ['semester', 'tahunan'])->default('semester');
                $table->string('tingkat_default', 50)->default('Universitas'); // Universitas, Fakultas, Fakultas / Prodi
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Seed 14 Master Jenis Kepanitiaan UIS (idempotent via updateOrInsert)
        $defaults = [
            ['kode' => 'KONVERSI', 'nama' => 'Panitia Konversi', 'siklus' => 'semester', 'tingkat_default' => 'Fakultas / Prodi', 'urutan' => 1],
            ['kode' => 'KPM', 'nama' => 'Panitia KPM', 'siklus' => 'semester', 'tingkat_default' => 'Fakultas / Universitas', 'urutan' => 2],
            ['kode' => 'KRS', 'nama' => 'Panitia KRS', 'siklus' => 'semester', 'tingkat_default' => 'Fakultas / Prodi', 'urutan' => 3],
            ['kode' => 'SEMPRO_TA', 'nama' => 'Panitia Sempro & Tugas Akhir', 'siklus' => 'semester', 'tingkat_default' => 'Fakultas / Prodi', 'urutan' => 4],
            ['kode' => 'UTS_UAS', 'nama' => 'Panitia UTS-UAS', 'siklus' => 'semester', 'tingkat_default' => 'Fakultas / Universitas', 'urutan' => 5],
            ['kode' => 'YUDISIUM', 'nama' => 'Panitia Yudisium', 'siklus' => 'semester', 'tingkat_default' => 'Fakultas', 'urutan' => 6],
            ['kode' => 'SP', 'nama' => 'Panitia Semester Pendek (SP)', 'siklus' => 'semester', 'tingkat_default' => 'Fakultas / Prodi', 'urutan' => 7],
            ['kode' => 'TOEFL', 'nama' => 'Panitia TOEFL (SK TOEFL)', 'siklus' => 'semester', 'tingkat_default' => 'Universitas / UPT', 'urutan' => 8],
            ['kode' => 'PMB', 'nama' => 'Panitia PMB', 'siklus' => 'tahunan', 'tingkat_default' => 'Universitas', 'urutan' => 9],
            ['kode' => 'WISUDA', 'nama' => 'Panitia Wisuda', 'siklus' => 'tahunan', 'tingkat_default' => 'Universitas', 'urutan' => 10],
            ['kode' => 'PKKMB', 'nama' => 'Panitia PKKMB', 'siklus' => 'tahunan', 'tingkat_default' => 'Universitas', 'urutan' => 11],
            ['kode' => 'ESQ', 'nama' => 'Panitia ESQ', 'siklus' => 'tahunan', 'tingkat_default' => 'Universitas', 'urutan' => 12],
            ['kode' => 'KULIAH_UMUM', 'nama' => 'Panitia Kuliah Umum', 'siklus' => 'tahunan', 'tingkat_default' => 'Universitas / Fakultas', 'urutan' => 13],
            ['kode' => 'MILAD', 'nama' => 'Panitia MILAD', 'siklus' => 'tahunan', 'tingkat_default' => 'Universitas', 'urutan' => 14],
        ];

        $now = now();
        foreach ($defaults as $row) {
            DB::table('jenis_kepanitiaans')->updateOrInsert(
                ['kode' => $row['kode']],
                array_merge($row, ['is_active' => true, 'updated_at' => $now, 'created_at' => $now])
            );
        }

        // 2. Tambah kolom relasi workspace kepanitiaan pada tabel kegiatans (additive, aman untuk data lama)
        Schema::table('kegiatans', function (Blueprint $table) {
            if (!Schema::hasColumn('kegiatans', 'jenis_kepanitiaan_id')) {
                $table->unsignedBigInteger('jenis_kepanitiaan_id')->nullable()->after('periode_akademik_id')->index();
            }
            if (!Schema::hasColumn('kegiatans', 'sk_kepanitiaan_id')) {
                $table->unsignedBigInteger('sk_kepanitiaan_id')->nullable()->after('jenis_kepanitiaan_id')->index();
            }
            if (!Schema::hasColumn('kegiatans', 'tingkat_kepanitiaan')) {
                $table->string('tingkat_kepanitiaan', 50)->nullable()->after('sk_kepanitiaan_id');
            }
            if (!Schema::hasColumn('kegiatans', 'unit_pelaksana')) {
                $table->string('unit_pelaksana', 150)->nullable()->after('tingkat_kepanitiaan');
            }
        });

        // 3. Tambah kolom alur validasi LPJ pada tabel lpjs
        if (Schema::hasTable('lpjs')) {
            Schema::table('lpjs', function (Blueprint $table) {
                if (!Schema::hasColumn('lpjs', 'status_validasi')) {
                    $table->string('status_validasi', 40)->default('Menunggu Validasi')->after('link_lpj');
                }
                if (!Schema::hasColumn('lpjs', 'catatan_validasi')) {
                    $table->text('catatan_validasi')->nullable()->after('status_validasi');
                }
                if (!Schema::hasColumn('lpjs', 'validated_by')) {
                    $table->unsignedBigInteger('validated_by')->nullable()->after('catatan_validasi');
                }
                if (!Schema::hasColumn('lpjs', 'validated_at')) {
                    $table->timestamp('validated_at')->nullable()->after('validated_by');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lpjs')) {
            Schema::table('lpjs', function (Blueprint $table) {
                foreach (['validated_at', 'validated_by', 'catatan_validasi', 'status_validasi'] as $col) {
                    if (Schema::hasColumn('lpjs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::table('kegiatans', function (Blueprint $table) {
            foreach (['unit_pelaksana', 'tingkat_kepanitiaan', 'sk_kepanitiaan_id', 'jenis_kepanitiaan_id'] as $col) {
                if (Schema::hasColumn('kegiatans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('jenis_kepanitiaans');
    }
};
