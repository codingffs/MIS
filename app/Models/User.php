<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_PARTNER = 'partner';
    public const ROLE_FILE_EXECUTIVE = 'file_executive';
    public const ROLE_DOCUMENT_STAFF = 'document_staff';
    public const ROLE_ACCOUNTS = 'accounts';
    public const ROLE_CLIENT = 'client';

    public const ROLES = [
        self::ROLE_SUPER_ADMIN => 'Super Admin / Owner',
        self::ROLE_PARTNER => 'Partner / Manager',
        self::ROLE_FILE_EXECUTIVE => 'File Executive',
        self::ROLE_DOCUMENT_STAFF => 'Document Staff',
        self::ROLE_ACCOUNTS => 'Accounts',
        self::ROLE_CLIENT => 'Client (Read-only Portal)',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
        'client_id',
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

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        return in_array($this->role, $roles, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isPartnerOrAdmin(): bool
    {
        return $this->hasRole([self::ROLE_SUPER_ADMIN, self::ROLE_PARTNER]);
    }
}
