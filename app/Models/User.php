<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_HR = 'hr';

    public const ROLE_HEAD = 'head';

    public const ROLE_DIREKSI = 'direksi';

    public const ROLES = [self::ROLE_ADMIN, self::ROLE_HR, self::ROLE_HEAD, self::ROLE_DIREKSI];

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isHr(): bool
    {
        return $this->role === self::ROLE_HR;
    }

    public function canManageHr(): bool
    {
        return $this->isAdmin() || $this->isHr();
    }

    public function isHead(): bool
    {
        return $this->role === self::ROLE_HEAD;
    }

    public function isDirector(): bool
    {
        return $this->role === self::ROLE_DIREKSI;
    }
}
