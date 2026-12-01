<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampsiteImage extends Model
{
    use HasFactory;

    protected $fillable = ['campsite_id', 'path', 'caption', 'alt', 'sort_order'];

    public function campsite()
    {
        return $this->belongsTo(Campsite::class);
    }

    public function url(): string
    {
        return asset('storage/'.ltrim($this->path, '/'));
    }
}
