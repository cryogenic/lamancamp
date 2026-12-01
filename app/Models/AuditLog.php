<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'actor_id', 'action', 'subject_type', 'subject_id', 'description', 'meta', 'ip', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
