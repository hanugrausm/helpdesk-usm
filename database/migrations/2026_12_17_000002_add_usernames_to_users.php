<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique();
            $table->timestamp('archived_at')->nullable()->index();
            $table->string('archived_email', 180)->nullable();
            $table->string('archived_username', 40)->nullable();
        });

        DB::table('users')->orderBy('id')->chunkById(100, function ($users) {
            foreach ($users as $user) {
                $base = strtolower(explode('@', $user->email)[0]);
                $base = trim(substr(preg_replace('/[^a-z0-9_.-]+/', '', $base), 0, 30), '.-');
                if (strlen($base) < 3) {
                    $base = 'user';
                }
                $username = $base;
                $i = 2;
                while (DB::table('users')->where('username', $username)->exists()) {
                    $username = $base.'-'.$i++;
                }
                DB::table('users')->where('id', $user->id)->update(['username' => $username]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['username', 'archived_at', 'archived_email', 'archived_username']);
        });
    }
};
