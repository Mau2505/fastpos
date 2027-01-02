<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'password',
        'pin_hash',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'pin_hash',
        'remember_token',
    ];

    /**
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

    public function verifyPin(string $pin): bool
    {
        if (! $this->pin_hash || ! $this->is_active) {
            return false;
        }

        return Hash::check($pin, $this->pin_hash);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || $this->email === 'admin@pos.local';
    }

    public function isCashier(): bool
    {
        return $this->role === 'cajero';
    }

    public function isKitchen(): bool
    {
        return $this->role === 'cocina';
    }

    public function isWaiter(): bool
    {
        return ! $this->isAdmin() && ! $this->isCashier() && ! $this->isKitchen();
    }

    public function canCharge(): bool
    {
        return $this->isAdmin() || $this->isCashier();
    }

    public function canAccessKitchen(): bool
    {
        return in_array($this->role, ['cocina', 'admin'], true);
    }

    public function roleLabel(): string
    {
        return match (true) {
            $this->isAdmin() => 'Admin',
            $this->isCashier() => 'Cajero',
            $this->isKitchen() => 'Cocina',
            default => 'Mesero',
        };
    }
}
