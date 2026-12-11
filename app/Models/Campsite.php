<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Campsite extends Model
{
    use HasFactory, HasLocalizedFields;

    protected $fillable = [
        'owner_id', 'slug', 'name_en', 'name_ms', 'tagline_en', 'tagline_ms',
        'description_en', 'description_ms', 'address', 'district', 'state',
        'postcode', 'latitude', 'longitude', 'phone', 'email', 'website',
        'policies_en', 'policies_ms', 'status', 'deposit_mode', 'allow_deposit_payment',
        'plan_path', 'plan_width', 'plan_height', 'plan_version',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'plan_version' => 'integer',
            'allow_deposit_payment' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getNameAttribute(): string
    {
        return $this->localized('name') ?? '';
    }

    public function getTaglineAttribute(): ?string
    {
        return $this->localized('tagline');
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->localized('description');
    }

    public function getPoliciesAttribute(): ?string
    {
        return $this->localized('policies');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function categories()
    {
        return $this->hasMany(CampLotCategory::class)->orderBy('sort_order');
    }

    public function lots()
    {
        return $this->hasMany(CampLot::class)->orderBy('sort_order');
    }

    public function facilities()
    {
        return $this->hasMany(Facility::class)->orderBy('sort_order');
    }

    public function memberships()
    {
        return $this->hasMany(CampsiteMembership::class);
    }

    public function images()
    {
        return $this->hasMany(CampsiteImage::class)->orderBy('sort_order');
    }

    public function mainImage(): ?CampsiteImage
    {
        if ($this->relationLoaded('images')) {
            return $this->images->firstWhere('is_main', true) ?? $this->images->first();
        }

        return $this->images()->orderByDesc('is_main')->first();
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function publishedLots()
    {
        return $this->lots()->where('status', 'active');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function depositMode(): string
    {
        return in_array($this->deposit_mode, ['fixed', 'half', 'none'], true)
            ? $this->deposit_mode
            : 'fixed';
    }

    public function depositAmountFor(CampLot $lot, float $subtotal): float
    {
        return match ($this->depositMode()) {
            'none' => 0.0,
            'half' => round($subtotal * 0.5, 2),
            default => (float) $lot->deposit_amount,
        };
    }

    public function totalFor(CampLot $lot, float $subtotal, float $fees = 0.0, ?float $overrideDeposit = null): float
    {
        $deposit = $overrideDeposit ?? $this->depositAmountFor($lot, $subtotal);

        if ($this->depositMode() === 'half') {
            return round($subtotal + $fees, 2);
        }

        return round($subtotal + $deposit + $fees, 2);
    }

    public function allowsDepositChoice(CampLot $lot): bool
    {
        if (! ($this->allow_deposit_payment ?? true)) {
            return false;
        }

        return match ($this->depositMode()) {
            'none' => false,
            'half' => true,
            default => (float) $lot->deposit_amount > 0,
        };
    }

    public function depositSummaryLabel(CampLot $lot): ?string
    {
        return match ($this->depositMode()) {
            'none' => null,
            'half' => __('booking.deposit_half_badge'),
            default => (float) $lot->deposit_amount > 0
                ? __('booking.deposit_fixed_badge', ['amount' => number_format((float) $lot->deposit_amount, 2)])
                : null,
        };
    }
}
