<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Facility extends Model
{
    use HasFactory, HasLocalizedFields;

    protected $fillable = ['name_en', 'name_ms', 'icon', 'sort_order'];

    public function getNameAttribute(): string
    {
        return $this->localized('name') ?? '';
    }

    public function lots()
    {
        return $this->belongsToMany(CampLot::class, 'camp_lot_facility');
    }
}
