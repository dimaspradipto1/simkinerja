<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('external_apps')) {
            Schema::create('external_apps', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->string('url', 255);
                $table->string('sso_callback_path', 150)->default('/sso/callback');
                $table->string('sso_secret', 128)->nullable();
                $table->string('api_key', 128)->nullable();
                $table->string('default_parent_title', 200)->nullable();
                $table->string('icon', 60)->default('bi-box-arrow-up-right');
                $table->string('icon_bg', 20)->default('#e6f6ec');
                $table->string('icon_color', 20)->default('#046B26');
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });

            $now = now();
            DB::table('external_apps')->insert([
                [
                    'code' => 'mybaak',
                    'name' => 'MyBAAK',
                    'description' => 'Layanan Akademik, KRS, Surat & Wisuda',
                    'url' => rtrim((string) env('MYBAAK_URL', 'https://mybaak.uisbatam.com'), '/'),
                    'sso_callback_path' => '/sso/callback',
                    'sso_secret' => env('MYBAAK_SSO_SECRET', env('UIS_SSO_SECRET')) ?: Str::random(48),
                    'api_key' => env('MYBAAK_API_KEY', env('UIS_INTEGRATION_API_KEY')) ?: Str::random(48),
                    'default_parent_title' => 'Layanan Operasional MyBAAK',
                    'icon' => 'bi-mortarboard-fill',
                    'icon_bg' => '#e0f2fe',
                    'icon_color' => '#0369a1',
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'sihumas',
                    'name' => 'SIHUMAS',
                    'description' => 'Berita, Publikasi, Dokumentasi & Humas UIS',
                    'url' => rtrim((string) env('SIHUMAS_URL', 'https://sihumas.uisbatam.com'), '/'),
                    'sso_callback_path' => '/sso/callback',
                    'sso_secret' => env('SIHUMAS_SSO_SECRET', env('UIS_SSO_SECRET')) ?: Str::random(48),
                    'api_key' => env('SIHUMAS_API_KEY', env('UIS_INTEGRATION_API_KEY')) ?: Str::random(48),
                    'default_parent_title' => 'Layanan Operasional SIHUMAS',
                    'icon' => 'bi-megaphone-fill',
                    'icon_bg' => '#f3e8ff',
                    'icon_color' => '#7c3aed',
                    'is_active' => true,
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('external_apps');
    }
};
