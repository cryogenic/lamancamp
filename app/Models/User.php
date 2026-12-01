<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'locale', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function campsites()
    {
        return $this->hasMany(Campsite::class, 'owner_id');
    }

    public function memberships()
    {
        return $this->hasMany(CampsiteMembership::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function canAccessCampsite(Campsite $campsite): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->memberships()
            ->where('campsite_id', $campsite->id)
            ->where('status', 'active')
            ->exists();
    }
}
