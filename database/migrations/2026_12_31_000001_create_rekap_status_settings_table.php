<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rekap_status_settings')) {
            Schema::create('rekap_status_settings', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('label', 100);
                $table->string('rekomendasi', 255);
                $table->decimal('min_rasio_total', 6, 1)->default(0);
                $table->decimal('min_rasio_rutinitas', 6, 1)->default(0);
                $table->string('badge_style', 30)->default('muted');
                $table->unsignedSmallInteger('sort_order')->default(10);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_status_settings');
    }
};
