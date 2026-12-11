<?php

namespace App\Support;

class FacilityIcons
{
    /**
     * Icon keys available in the facility icon picker.
     * Each key maps to a translation entry under "facility.<key>"
     * and to a drawing inside resources/views/partials/facility-icon.blade.php.
     */
    public const KEYS = [
        'toilet',
        'shower',
        'water',
        'power',
        'wifi',
        'fire',
        'bbq',
        'kitchen',
        'fridge',
        'picnic',
        'tent',
        'parking',
        'lake',
        'boat',
        'playground',
        'pet',
        'accessible',
        'trash',
        'washer',
        'security',
    ];

    public static function keys(): array
    {
        return self::KEYS;
    }

    public static function knows(?string $key): bool
    {
        return $key !== null && in_array($key, self::KEYS, true);
    }

    public static function label(?string $key): ?string
    {
        return self::knows($key) ? __('facility.'.$key) : null;
    }
}
