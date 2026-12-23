<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kepanitiaan_sesi_absensis')) {
            Schema::table('kepanitiaan_sesi_absensis', function (Blueprint $table) {
                if (!Schema::hasColumn('kepanitiaan_sesi_absensis', 'periode_akademik_id')) {
                    $table->foreignId('periode_akademik_id')->nullable()->after('kepanitiaan_id')->constrained('periode_akademiks')->nullOnDelete();
                }
                if (!Schema::hasColumn('kepanitiaan_sesi_absensis', 'tahun_kalender')) {
                    $table->unsignedSmallInteger('tahun_kalender')->nullable()->after('periode_akademik_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kepanitiaan_sesi_absensis')) {
            Schema::table('kepanitiaan_sesi_absensis', function (Blueprint $table) {
                if (Schema::hasColumn('kepanitiaan_sesi_absensis', 'periode_akademik_id')) {
                    $table->dropConstrainedForeignId('periode_akademik_id');
                }
                if (Schema::hasColumn('kepanitiaan_sesi_absensis', 'tahun_kalender')) {
                    $table->dropColumn('tahun_kalender');
                }
            });
        }
    }
};
