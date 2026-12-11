<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampLot extends Model
{
    use HasFactory, HasLocalizedFields;

    protected $fillable = [
        'campsite_id', 'category_id', 'code', 'name_en', 'name_ms',
        'description_en', 'description_ms', 'capacity', 'price_per_night',
        'deposit_amount', 'size_sqm', 'shape', 'color', 'photo_path', 'coordinates', 'status', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'coordinates' => 'array',
            'price_per_night' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'capacity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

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

    public function category()
    {
        return $this->belongsTo(CampLotCategory::class, 'category_id');
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'camp_lot_facility');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function blocks()
    {
        return $this->hasMany(CampLotBlock::class)->orderBy('start_date');
    }

    /**
     * Lots that are active and have no booking or manual block overlapping the dates.
     */
    public function scopeAvailableBetween(Builder $query, string $checkIn, string $checkOut): Builder
    {
        return $query->where('status', 'active')
            ->whereDoesntHave('bookings', function (Builder $q) use ($checkIn, $checkOut) {
                $q->whereIn('status', ['pending_payment', 'confirmed', 'checked_in'])
                    ->where('check_in', '<', $checkOut)
                    ->where('check_out', '>', $checkIn);
            })
            ->whereDoesntHave('blocks', function (Builder $q) use ($checkIn, $checkOut) {
                $q->where('start_date', '<', $checkOut)
                    ->where('end_date', '>=', $checkIn);
            });
    }

    public function isBlockedOn(string $date): bool
    {
        return $this->blocks->contains(fn (CampLotBlock $block) => $block->covers($date));
    }

    public function upcomingBlocks()
    {
        return $this->blocks()->where('end_date', '>=', now()->toDateString())->get();
    }

    public function photoUrl(): string
    {
        if ($this->photo_path) {
            return asset('storage/'.ltrim($this->photo_path, '/'));
        }

        return asset('assets/img/lot-placeholder.svg');
    }
}
