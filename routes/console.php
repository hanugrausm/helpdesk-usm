<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('helpdesk:reset-owner-2fa {username}', function () {
    $owner = \App\Models\User::where('username', strtolower(trim($this->argument('username'))))
        ->where('role', 'owner')->where('active', true)->whereNull('archived_at')->first();
    if (!$owner) {
        $this->error('Owner aktif tidak ditemukan.');
        return 1;
    }
    if (!$this->confirm('Reset 2FA Owner dan akhiri semua sesi akun ini?')) {
        $this->warn('Tidak ada perubahan.');
        return 1;
    }
    \Illuminate\Support\Facades\DB::transaction(function () use ($owner) {
        \Illuminate\Support\Facades\DB::table('owner_mfa')->where('user_id',$owner->id)->delete();
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id',$owner->id)->delete();
        $operator=new \App\Models\User;
        $operator->setRawAttributes(['username'=>'server-cli','role'=>'operator']);
        \App\Services\AuditTrail::record('mfa.server_reset','owner #'.$owner->id,[], $operator);
    });
    $this->info('2FA direset. Masuk dengan password dan aktifkan kembali perlindungan.');
    return 0;
})->purpose('Reset registrasi 2FA Owner melalui akses shell server, bukan endpoint web');
