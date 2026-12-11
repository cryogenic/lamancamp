<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampsiteImage extends Model
{
    use HasFactory;

    protected $fillable = ['campsite_id', 'path', 'caption', 'alt', 'sort_order', 'is_main'];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
        ];
    }

    public function campsite()
    {
        return $this->belongsTo(Campsite::class);
    }

    public function url(): string
    {
        return asset('storage/'.ltrim($this->path, '/'));
    }
}
