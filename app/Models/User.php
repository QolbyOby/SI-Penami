<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    public function isKetuaTim(): bool
    {
        return $this->role === 'ketua_tim';
    }

    public function isPegawai(): bool
    {
        return $this->role === 'pegawai';
    }

    public function isKepalaBps(): bool
    {
        return $this->isViewer();
    }

    public function canManageMaster(): bool
    {
        return $this->isAdmin();
    }

    public function canManageParticipants(): bool
    {
        return in_array($this->role, ['admin', 'ketua_tim'], true);
    }

    public function canEvaluate(): bool
    {
        return in_array($this->role, ['admin', 'ketua_tim', 'pegawai'], true);
    }

    public function canManageUsers(): bool
    {
        return $this->isAdmin();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Admin',
            'viewer' => 'Viewer',
            'ketua_tim' => 'Ketua Tim',
            'pegawai' => 'Pegawai',
            default => ucfirst((string) $this->role),
        };
    }
}
