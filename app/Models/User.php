<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['admin' => 'Administrator', 'petugas' => 'Petugas TI', 'mahasiswa' => 'Mahasiswa'];

    protected $attributes = ['role' => 'mahasiswa', 'active' => true];

    protected $fillable = ['name', 'email', 'username', 'password', 'program_studi'];

    protected $hidden = ['password', 'remember_token', 'archived_email', 'archived_username'];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (! $user->username) {
                $base = strtolower(explode('@', $user->email)[0]);
                $base = trim(substr(preg_replace('/[^a-z0-9_.-]+/', '', $base), 0, 30), '.-');
                if (strlen($base) < 3) {
                    $base = 'user';
                }
                $username = $base;
                $i = 2;
                while (static::where('username', $username)->exists()) {
                    $username = $base.'-'.$i++;
                }
                $user->username = $username;
            }
        });
    }

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'active' => 'boolean', 'archived_at' => 'datetime'];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function displayName(): string
    {
        return $this->name.($this->archived_at ? ' (diarsipkan)' : '');
    }

    public function roleName(): string
    {
        return self::ROLES[$this->role] ?? 'Tidak dikenal';
    }
}
