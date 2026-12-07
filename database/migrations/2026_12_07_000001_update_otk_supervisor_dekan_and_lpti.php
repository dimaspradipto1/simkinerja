<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Menyelaraskan struktur OTK:
     * - Dekan Fakultas (FEB, FST, FIKES) berada di bawah koordinasi Wakil Rektor I
     * - Kepala LPTI (Dr. Muhammad Ropianto) berada di bawah koordinasi Wakil Rektor II
     */
    public function up(): void
    {
        $wr1 = DB::table('users')
            ->where('is_active', true)
            ->where('jabatan', 'LIKE', '%WAKIL REKTOR I%')
            ->where('jabatan', 'NOT LIKE', '%WAKIL REKTOR II%')
            ->where('jabatan', 'NOT LIKE', '%WAKIL REKTOR III%')
            ->first();

        $wr2 = DB::table('users')
            ->where('is_active', true)
            ->where('jabatan', 'LIKE', '%WAKIL REKTOR II%')
            ->where('jabatan', 'NOT LIKE', '%WAKIL REKTOR III%')
            ->first();

        // 1. Pindahkan Dekan (bukan Wakil Dekan) ke bawah Wakil Rektor I
        if ($wr1) {
            DB::table('users')
                ->where('is_active', true)
                ->where('jabatan', 'LIKE', '%DEKAN%')
                ->where('jabatan', 'NOT LIKE', '%WAKIL DEKAN%')
                ->update([
                    'supervisor_id' => $wr1->id,
                    'updated_at' => now(),
                ]);
        }

        // 2. Pindahkan Kepala LPTI (Dr. Muhammad Ropianto) ke bawah Wakil Rektor II
        if ($wr2) {
            DB::table('users')
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->where('name', 'LIKE', '%ROPIANTO%')
                      ->orWhere('jabatan', 'LIKE', '%KEPALA LPTI%')
                      ->orWhere('jabatan', 'LIKE', '%KA. LPTI%')
                      ->orWhere('jabatan', 'LIKE', '%KA. UPT LPTI%');
                })
                ->update([
                    'supervisor_id' => $wr2->id,
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak perlu revert paksa agar perubahan OTK tetap aman
    }
};
