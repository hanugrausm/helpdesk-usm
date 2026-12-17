<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function () {
            if (! DB::table('users')->exists()) {
                // Instalasi baru: DatabaseSeeder menyiapkan Owner dan Dosen.
                return;
            }
            if (! DB::table('users')->where('role', 'owner')->where('active', true)->whereNull('archived_at')->exists()) {
                $hans = DB::table('users')->whereRaw('LOWER(username) = ?', ['hans'])
                    ->where('role', 'admin')->where('active', true)->whereNull('archived_at')->first();
                if (! $hans) {
                    throw new RuntimeException('Owner belum ditemukan. Pastikan username akun Admin milik Hans adalah hans dan aktif sebelum migrasi.');
                }
                DB::table('users')->where('id', $hans->id)->update(['role' => 'owner', 'updated_at' => now()]);
            }
            User::provisionLecturer();
        });
    }

    public function down(): void
    {
        // Tidak menurunkan hak Owner atau menghapus akun yang telah digunakan.
    }
};
