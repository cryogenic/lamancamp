<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampsiteMembership extends Model
{
    use HasFactory;

    protected $fillable = [
        'campsite_id', 'user_id', 'status', 'revoked_at', 'revoked_by', 'reason',
    ];

    protected function casts(): array
    {
        return ['revoked_at' => 'datetime'];
    }

    public function campsite()
    {
        return $this->belongsTo(Campsite::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function revokedBy()
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
