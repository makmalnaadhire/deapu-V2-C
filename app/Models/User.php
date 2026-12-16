<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PENELITI = 'peneliti';

    public const ROLE_PENGELOLA = 'pengelola';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isPeneliti(): bool
    {
        return $this->role === self::ROLE_PENELITI;
    }

    public function isPengelola(): bool
    {
        return $this->role === self::ROLE_PENGELOLA;
    }

    public function auditImports(): HasMany
    {
        return $this->hasMany(AuditImport::class);
    }

    public function manualVerifications(): HasMany
    {
        return $this->hasMany(ManualVerification::class);
    }

    public function indexSnapshots(): HasMany
    {
        return $this->hasMany(IndexSnapshot::class, 'dibuat_oleh');
    }
}
