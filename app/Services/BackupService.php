<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BackupService
{
    public const MAX_BYTES = 12 * 1024 * 1024;
    private const MAX_ROWS = 20000;
    private const MAGIC = 'HDUSM001';
    private const TABLES = ['users', 'categories', 'tickets', 'ticket_events', 'alerts', 'access_logs', 'system_settings'];

    public function create(string $passphrase): string
    {
        $this->checkDriver();
        $payload = DB::transaction(function () {
            $tables = [];
            $files = [];
            $bytes = 0;
            $count = 0;
            foreach (self::TABLES as $table) {
                $tables[$table] = [];
                foreach (DB::table($table)->orderBy('id')->cursor() as $record) {
                    $row = (array) $record;
                    // Never export reusable sessions, remember tokens or password reset tokens.
                    if ($table === 'users') {
                        $row['remember_token'] = null;
                    }
                    $count++;
                    $bytes += strlen(json_encode($row, JSON_THROW_ON_ERROR)) + 1;
                    $this->checkSize($bytes, $count);
                    $tables[$table][] = $row;
                    if ($table === 'tickets' && ($path = $row['attachment'] ?? null) && ! isset($files[$path])) {
                        if (! $this->safePath($path) || ! Storage::disk('local')->exists($path)) {
                            throw new RuntimeException('Ada lampiran tiket yang hilang atau tidak valid. Periksa lampiran sebelum membuat backup.');
                        }
                        $size = Storage::disk('local')->size($path);
                        if ($size > 4 * 1024 * 1024) {
                            throw new RuntimeException('Lampiran melebihi batas ukuran backup.');
                        }
                        $bytes += (int) ceil($size / 3) * 4 + strlen($path) + 10;
                        $this->checkSize($bytes, $count);
                        $content = Storage::disk('local')->get($path);
                        if (! is_string($content) || strlen($content) !== $size) {
                            throw new RuntimeException('Lampiran tidak dapat dibaca. Tidak ada backup parsial yang dihasilkan.');
                        }
                        $files[$path] = base64_encode($content);
                    }
                }
            }

            return ['format' => 1, 'created_at' => now()->toIso8601String(), 'tables' => $tables, 'attachments' => $files];
        });

        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        unset($payload);
        $this->checkSize(strlen($json), 0);

        $salt = random_bytes(16);
        $nonce = random_bytes(12);
        $key = hash_pbkdf2('sha256', $passphrase, $salt, 210000, 32, true);
        $tag = '';
        $encrypted = openssl_encrypt($json, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, self::MAGIC, 16);
        if ($encrypted === false) {
            throw new RuntimeException('Enkripsi backup gagal.');
        }

        return self::MAGIC.$salt.$nonce.$tag.$encrypted;
    }

    public function restore(string $blob, string $passphrase): void
    {
        $this->checkDriver();
        if (strlen($blob) <= 52 || strlen($blob) > self::MAX_BYTES + 52 || ! str_starts_with($blob, self::MAGIC)) {
            throw new RuntimeException('Format atau ukuran file backup tidak valid.');
        }
        $key = hash_pbkdf2('sha256', $passphrase, substr($blob, 8, 16), 210000, 32, true);
        $json = openssl_decrypt(substr($blob, 52), 'aes-256-gcm', $key, OPENSSL_RAW_DATA,
            substr($blob, 24, 12), substr($blob, 36, 16), self::MAGIC);
        unset($blob);
        if ($json === false) {
            throw new RuntimeException('Kata sandi backup salah atau file telah rusak/diubah.');
        }
        $payload = json_decode($json, true, 128, JSON_THROW_ON_ERROR);
        unset($json);
        $this->validatePayload($payload);

        $disk = Storage::disk('local');
        $newPaths = [];
        $oldPaths = DB::table('tickets')->whereNotNull('attachment')->pluck('attachment')->all();
        $prefix = 'bukti/restore-'.Str::random(24).'/';
        try {
            // New unique file paths, do not overwrite live attachments.
            foreach ($payload['attachments'] as $old => $encoded) {
                $new = $prefix.Str::random(24).'.'.pathinfo($old, PATHINFO_EXTENSION);
                $bytes = base64_decode($encoded, true);
                if ($bytes === false || strlen($bytes) > 4 * 1024 * 1024) {
                    throw new RuntimeException('Isi lampiran backup tidak valid.');
                }
                $newPaths[$old] = $new;
                if (! $disk->put($new, $bytes)) {
                    throw new RuntimeException('Penyimpanan lampiran gagal. Data lama tidak diubah.');
                }
            }
            unset($payload['attachments']);

            foreach ($payload['tables']['tickets'] as &$ticket) {
                if ($ticket['attachment'] !== null) {
                    $ticket['attachment'] = $newPaths[$ticket['attachment']];
                }
            }
            unset($ticket);

            DB::transaction(function () use ($payload) {
                foreach (array_reverse(self::TABLES) as $table) {
                    DB::table($table)->delete();
                }
                foreach (self::TABLES as $table) {
                    foreach (array_chunk($payload['tables'][$table], 40) as $rows) {
                        if ($table === 'users') {
                            foreach ($rows as &$row) {
                                $row['remember_token'] = null;
                            }
                            unset($row);
                        }
                        DB::table($table)->insert($rows);
                    }
                }
                // Invalidate all existing authentication state.
                DB::table('owner_mfa')->delete();
                DB::table('sessions')->delete();
                DB::table('password_reset_tokens')->delete();
                DB::table('jobs')->delete();
                DB::table('job_batches')->delete();
                DB::table('failed_jobs')->delete();

                if (DB::select('PRAGMA foreign_key_check')) {
                    throw new RuntimeException('Relasi database backup tidak valid.');
                }
            });
        } catch (Throwable $e) {
            if ($newPaths) {
                try {
                    $disk->delete(array_values($newPaths));
                } catch (Throwable) {
                    // The live database still points at original files.
                }
            }
            throw $e;
        }

        // Only remove superseded, known attachment paths after a successful commit.
        try {
            $safeOld = array_values(array_filter($oldPaths, fn ($path) => $this->safePath($path) && ! in_array($path, $newPaths, true)));
            if ($safeOld) {
                $disk->delete($safeOld);
            }
        } catch (Throwable) {
            // Cleanup failure must not report a committed restore as failed.
        }
    }

    private function validatePayload(mixed $payload): void
    {
        if (! is_array($payload) || ($payload['format'] ?? null) !== 1
            || ! is_array($payload['tables'] ?? null) || ! is_array($payload['attachments'] ?? null)
            || array_keys($payload['tables']) !== self::TABLES) {
            throw new RuntimeException('Backup tidak kompatibel dengan versi aplikasi ini.');
        }

        $count = 0;
        foreach (self::TABLES as $table) {
            $columns = Schema::getColumnListing($table);
            sort($columns);
            $rows = $payload['tables'][$table];
            if (! is_array($rows) || ! array_is_list($rows)) {
                throw new RuntimeException('Struktur data backup tidak valid.');
            }
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    throw new RuntimeException('Baris backup tidak valid.');
                }
                $keys = array_keys($row);
                sort($keys);
                if ($columns !== $keys) {
                    throw new RuntimeException('Skema backup berbeda dari database saat ini.');
                }
                foreach ($row as $value) {
                    if (! is_null($value) && ! is_scalar($value)) {
                        throw new RuntimeException('Nilai backup tidak valid.');
                    }
                }
                $count++;
                $this->checkSize(0, $count);
            }
        }

        $hasAdmin = false;
        foreach ($payload['tables']['users'] as $user) {
            if (! isset(User::ROLES[$user['role']]) || ! is_string($user['password'])
                || ! password_get_info($user['password'])['algo']) {
                throw new RuntimeException('Data akun dalam backup tidak valid.');
            }
            if ($user['role'] === 'owner' && (bool) $user['active'] && $user['archived_at'] === null) {
                $hasAdmin = true;
            }
        }
        if (! $hasAdmin) {
            throw new RuntimeException('Backup harus memiliki minimal satu Owner aktif. Backup lama tanpa Owner tidak kompatibel dengan versi ini.');
        }

        $files = $payload['attachments'];
        $required = [];
        foreach ($payload['tables']['tickets'] as $ticket) {
            if (! isset(Ticket::PRIORITIES[$ticket['priority']], Ticket::STATES[$ticket['status']])) {
                throw new RuntimeException('Status atau prioritas tiket backup tidak valid.');
            }
            if ($ticket['attachment'] !== null) {
                if (! $this->safePath($ticket['attachment']) || ! isset($files[$ticket['attachment']])) {
                    throw new RuntimeException('Lampiran dalam backup tidak lengkap.');
                }
                $required[$ticket['attachment']] = true;
            }
        }
        if (count($required) !== count($files)) {
            throw new RuntimeException('Daftar lampiran backup tidak sesuai.');
        }
        foreach ($files as $path => $encoded) {
            if (! $this->safePath($path) || ! is_string($encoded) || strlen($encoded) > 5600000) {
                throw new RuntimeException('Lampiran backup tidak valid.');
            }
        }

        $settings = $payload['tables']['system_settings'];
        if (count($settings) > 1 || ($settings && (
            (int) $settings[0]['id'] !== 1 || Validator::make($settings[0], SystemSettings::rules())->fails()
        ))) {
            throw new RuntimeException('Pengaturan sistem dalam backup tidak valid.');
        }
    }

    private function safePath(mixed $path): bool
    {
        return is_string($path) && strlen($path) <= 240
            && preg_match('~^bukti/(?:restore-[A-Za-z0-9]+/)?[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|pdf)$~iD', $path) === 1;
    }

    private function checkSize(int $bytes, int $rows): void
    {
        if ($bytes > self::MAX_BYTES || $rows > self::MAX_ROWS) {
            throw new RuntimeException('Backup melebihi kapasitas 12 MiB atau 20.000 baris. Tidak ada data yang dikurangi; gunakan cadangan volume melalui administrator server.');
        }
    }

    private function checkDriver(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Fitur backup ini hanya mendukung SQLite.');
        }
    }
}
