<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampLotCategory extends Model
{
    use HasFactory, HasLocalizedFields;

    protected $fillable = [
        'campsite_id', 'name_en', 'name_ms', 'description_en', 'description_ms', 'sort_order',
    ];

    public function getNameAttribute(): string
    {
        return $this->localized('name') ?? '';
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->localized('description');
    }

    public function campsite()
    {
        return $this->belongsTo(Campsite::class);
    }

    public function lots()
    {
        return $this->hasMany(CampLot::class, 'category_id');
    }
}
