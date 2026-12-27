<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('kegiatans', 'is_pinned')) {
            Schema::table('kegiatans', function (Blueprint $table) {
                $table->boolean('is_pinned')->default(false)->after('parent_id');
                $table->index('is_pinned', 'kegiatans_is_pinned_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('kegiatans', 'is_pinned')) {
            Schema::table('kegiatans', function (Blueprint $table) {
                $table->dropIndex('kegiatans_is_pinned_index');
                $table->dropColumn('is_pinned');
            });
        }
    }
};
