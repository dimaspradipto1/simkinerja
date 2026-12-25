<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 100)->nullable()->unique()->after('name');
            });
        }

        // Generate username unik & rapi untuk semua pengguna yang belum punya username
        $users = DB::table('users')->orderBy('id')->get(['id', 'name', 'email', 'username']);
        $used = [];
        foreach ($users as $u) {
            if (!empty($u->username)) {
                $used[strtolower(trim($u->username))] = true;
            }
        }

        foreach ($users as $u) {
            if (!empty($u->username)) {
                continue;
            }

            $base = User::buildBaseUsername($u->name, $u->email);
            $candidate = $base;
            $counter = 2;
            while (isset($used[$candidate])) {
                $candidate = $base . $counter;
                $counter++;
            }

            $used[$candidate] = true;
            DB::table('users')->where('id', $u->id)->update(['username' => $candidate]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            });
        }
    }
};
