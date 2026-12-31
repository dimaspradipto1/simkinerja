<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permintaan_layanans')) {
            Schema::create('permintaan_layanans', function (Blueprint $table) {
                $table->id();
                $table->string('kode_tiket', 30)->unique();
                $table->unsignedBigInteger('requester_id')->index();
                $table->unsignedBigInteger('assignee_id')->index();
                $table->unsignedBigInteger('kegiatan_id')->nullable()->index();
                $table->string('jenis_layanan', 60)->default('Troubleshooting'); // Troubleshooting, Jaringan & Internet, Aplikasi & Akun, Lainnya
                $table->string('judul', 200);
                $table->text('deskripsi')->nullable();
                $table->string('lokasi', 150)->nullable();
                $table->string('prioritas', 20)->default('Normal'); // Normal, Mendesak
                $table->string('lampiran', 255)->nullable();
                $table->string('status', 30)->default('Menunggu')->index(); // Menunggu, Sedang Ditangani, Selesai, Dibatalkan
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('catatan_penyelesaian')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_layanans');
    }
};
