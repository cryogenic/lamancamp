<?php

namespace App\Models\Concerns;

trait HasLocalizedFields
{
    /**
     * Return the value for the active locale, falling back to English.
     */
    protected function localized(?string $field): ?string
    {
        if (! $field) {
            return null;
        }

        $value = $this->{$field.'_'.app()->getLocale()};

        return filled($value) ? $value : $this->{$field.'_en'};
    }
}
