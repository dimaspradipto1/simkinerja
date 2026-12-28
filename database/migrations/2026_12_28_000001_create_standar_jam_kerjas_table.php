<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('standar_jam_kerjas')) {
            Schema::create('standar_jam_kerjas', function (Blueprint $table) {
                $table->id();
                $table->string('source_app', 40)->default('sihumas')->index();
                $table->string('kode', 60);
                $table->string('nama_tugas', 120);
                $table->string('kata_kunci', 255)->nullable();
                $table->unsignedInteger('durasi_menit')->default(60);
                $table->string('keterangan', 255)->nullable();
                $table->unsignedSmallInteger('prioritas')->default(50);
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['source_app', 'kode']);
            });
        }

        if (Schema::hasTable('kegiatans') && !Schema::hasColumn('kegiatans', 'is_durasi_manual')) {
            Schema::table('kegiatans', function (Blueprint $table) {
                $table->boolean('is_durasi_manual')->default(false)->after('durasi_detik');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kegiatans') && Schema::hasColumn('kegiatans', 'is_durasi_manual')) {
            Schema::table('kegiatans', function (Blueprint $table) {
                $table->dropColumn('is_durasi_manual');
            });
        }

        Schema::dropIfExists('standar_jam_kerjas');
    }
};
