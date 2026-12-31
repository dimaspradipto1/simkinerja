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
                $table->string('kode_tiket', 32)->unique();
                $table->unsignedBigInteger('requester_id')->index();
                $table->string('requester_unit', 120)->nullable();
                $table->unsignedBigInteger('target_user_id')->index();
                $table->string('kategori_layanan', 80)->default('Troubleshooting & Perangkat');
                $table->string('judul', 255);
                $table->text('deskripsi')->nullable();
                $table->string('lokasi', 150)->nullable();
                $table->string('prioritas', 20)->default('Normal');
                $table->string('status', 30)->default('Menunggu')->index();
                $table->unsignedBigInteger('kegiatan_id')->nullable()->index();
                $table->text('catatan_penyelesaian')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_layanans');
    }
};
