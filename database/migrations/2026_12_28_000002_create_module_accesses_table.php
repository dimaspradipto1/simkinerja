<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('module_access_rules')) {
            Schema::create('module_access_rules', function (Blueprint $table) {
                $table->id();
                $table->string('module_code', 60)->unique();
                $table->string('access_mode', 20)->default('all'); // 'all' | 'restricted'
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('module_user_access')) {
            Schema::create('module_user_access', function (Blueprint $table) {
                $table->id();
                $table->string('module_code', 60)->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('granted_by')->nullable();
                $table->timestamps();

                $table->unique(['module_code', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('module_user_access');
        Schema::dropIfExists('module_access_rules');
    }
};
