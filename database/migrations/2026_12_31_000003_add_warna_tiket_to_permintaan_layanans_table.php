<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permintaan_layanans') && !Schema::hasColumn('permintaan_layanans', 'warna_tiket')) {
            Schema::table('permintaan_layanans', function (Blueprint $table) {
                $table->string('warna_tiket', 20)->nullable()->after('prioritas');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permintaan_layanans') && Schema::hasColumn('permintaan_layanans', 'warna_tiket')) {
            Schema::table('permintaan_layanans', function (Blueprint $table) {
                $table->dropColumn('warna_tiket');
            });
        }
    }
};
