<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('pengajuan_izins')) {
            Schema::create('pengajuan_izins', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('jenis', 30); // Sakit, Izin, Cuti, Dinas Luar
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai');
                $table->unsignedSmallInteger('jumlah_hari_kerja')->default(1);
                $table->text('keterangan');
                $table->string('bukti_file')->nullable();
                $table->string('status', 30)->default('Menunggu'); // Menunggu, Disetujui, Ditolak
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('catatan_atasan')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index(['supervisor_id', 'status']);
                $table->index(['tanggal_mulai', 'tanggal_selesai']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izins');
    }
};
