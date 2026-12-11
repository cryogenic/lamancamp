<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Facility extends Model
{
    use HasFactory, HasLocalizedFields;

    protected $fillable = ['campsite_id', 'name_en', 'name_ms', 'icon', 'sort_order'];

    public function getNameAttribute(): string
    {
        return $this->localized('name') ?? '';
    }

    public function campsite()
    {
        return $this->belongsTo(Campsite::class);
    }

    public function lots()
    {
        return $this->belongsToMany(CampLot::class, 'camp_lot_facility');
    }

    /**
     * Facilities shared by the platform plus the ones owned by the given campsite.
     */
    public function scopeAvailableFor(Builder $query, Campsite $campsite): Builder
    {
        return $query->where(function (Builder $query) use ($campsite) {
            $query->whereNull('campsite_id')->orWhere('campsite_id', $campsite->id);
        });
    }

    public function isShared(): bool
    {
        return $this->campsite_id === null;
    }
}
