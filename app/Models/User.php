<?php

namespace App\Models;

use App\Enums\Role;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'avatar', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    /** Nilai bawaan juga berlaku pada objek yang baru dibuat (default kolom DB tidak dimuat ulang oleh Eloquent). */
    protected $attributes = [
        'role' => 'customer',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    /** Menggantikan email berisi tautan bawaan Laravel dengan kode OTP 6 digit. */
    public function sendEmailVerificationNotification(): void
    {
        app(\App\Services\OtpService::class)->send($this->email, 'verify');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && match ($panel->getId()) {
            'admin' => $this->isAdmin(),
            'mitra' => $this->isOwner(),
            default => false,
        };
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isOwner(): bool
    {
        return $this->role === Role::Owner;
    }

    public function isCustomer(): bool
    {
        return $this->role === Role::Customer;
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class, 'owner_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function favoriteVenues(): BelongsToMany
    {
        return $this->belongsToMany(Venue::class, 'favorites')->withTimestamps();
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            Role::Admin => url('/admin'),
            Role::Owner => url('/mitra'),
            default => route('home'),
        };
    }
}
