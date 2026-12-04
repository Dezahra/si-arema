<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Determine whether the user can access the Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    /**
     * Determine whether the user holds the Administrator role.
     */
    public function isAdministrator(): bool
    {
        return $this->role === 'Administrator';
    }

    /**
     * Determine whether the user is an Administrator or Archive Officer (Petugas Arsip).
     */
    public function isArchiveOfficer(): bool
    {
        return in_array($this->role, ['Administrator', 'Petugas Arsip'], true);
    }

    /**
     * Determine whether the user is authorized to create, edit, import, or manage archive records.
     */
    public function canManageArchives(): bool
    {
        return in_array($this->role, ['Administrator', 'Petugas Arsip', 'Kepala Subbagian TU'], true);
    }

    /**
     * Get the archive boxes created by this user.
     */
    public function boxes(): HasMany
    {
        return $this->hasMany(ArchiveBox::class, 'user_id');
    }

    /**
     * Get the archive files uploaded/inputted by this user.
     */
    public function files(): HasMany
    {
        return $this->hasMany(ArchiveFile::class, 'user_id');
    }

    /**
     * Get loans recorded by this user.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(ArchiveLoan::class, 'user_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
