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

    protected $fillable = ['name', 'email', 'password', 'program_studi'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'active' => 'boolean'];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function roleName(): string
    {
        return self::ROLES[$this->role] ?? 'Tidak dikenal';
    }
}
