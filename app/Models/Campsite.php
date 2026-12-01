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
        'policies_en', 'policies_ms', 'status', 'plan_path', 'plan_width',
        'plan_height', 'plan_version',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'plan_version' => 'integer',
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

    public function memberships()
    {
        return $this->hasMany(CampsiteMembership::class);
    }

    public function images()
    {
        return $this->hasMany(CampsiteImage::class)->orderBy('sort_order');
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
}
