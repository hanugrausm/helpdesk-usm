<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['owner' => 'Owner', 'admin' => 'Administrator', 'dosen' => 'Dosen', 'petugas' => 'Petugas TI', 'mahasiswa' => 'Mahasiswa'];

    protected $attributes = ['role' => 'mahasiswa', 'active' => true];

    protected $fillable = ['name', 'email', 'username', 'password', 'program_studi'];

    protected $hidden = ['password', 'remember_token', 'archived_email', 'archived_username'];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (! $user->username) {
                $user->username = static::suggestUsername($user->name);
            }
        });
    }

    public static function suggestUsername(string $name): string
    {
        $firstName = preg_split('/\s+/u', trim($name), 2)[0] ?? '';
        $base = trim(substr(preg_replace('/[^a-z0-9_.-]+/', '', strtolower(Str::ascii($firstName))), 0, 30), '.-');
        $base = $base !== '' ? $base : 'user';
        $username = $base;
        $i = 2;
        while (static::whereRaw('LOWER(username) = ?', [$username])->exists()) {
            $username = $base.'-'.$i++;
        }

        return $username;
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

    public static function provisionLecturer(): void
    {
        if (static::where('role', 'dosen')->exists()) {
            return;
        }
        $email = 'dosen@example.test';
        if (static::where('email', $email)->exists()) {
            $email = 'dosen-'.strtolower(Str::random(12)).'@example.test';
        }
        $user = new static([
            'name' => 'Krida Pandu Gunata, S.Pd., M.Kom.',
            'username' => static::suggestUsername('dosen'),
            'email' => $email,
            'password' => Str::random(64),
        ]);
        $user->role = 'dosen';
        $user->active = false;
        $user->save();
    }

    public function managesTickets(): bool
    {
        return in_array($this->role, ['owner', 'admin'], true);
    }

    public function managedRoles(): array
    {
        return array_intersect_key(self::ROLES, array_flip($this->role === 'owner'
            ? ['admin', 'dosen', 'petugas', 'mahasiswa'] : ['petugas', 'mahasiswa']));
    }

    public function canManageUser(User $target): bool
    {
        return $this->managesTickets() && ! $this->is($target) && isset($this->managedRoles()[$target->role]);
    }

    public function roleName(): string
    {
        return self::ROLES[$this->role] ?? 'Tidak dikenal';
    }
}
