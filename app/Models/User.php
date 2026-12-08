<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'phone',
        'avatar',
        'permissions',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
            'permissions'       => 'array',
            'last_login_at'     => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** The admin can do everything. Everybody else only what was ticked for him. */
    public function hasPermission(string $key): bool
    {
        return $this->isAdmin() || in_array($key, $this->permissions ?? [], true);
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('uploads/avatars/' . $this->avatar) : null;
    }

    /** "096 765-1437" becomes "0967651437", so the same number written in two ways is still one number */
    public static function cleanPhone(?string $phone): ?string
    {
        $phone = preg_replace('/[^0-9+]/', '', (string) $phone);

        return $phone === '' ? null : $phone;
    }

    public function logins()
    {
        return $this->hasMany(UserLogin::class, 'user_id');
    }
}