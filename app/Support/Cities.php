<?php

namespace App\Support;

/** Canonical city list (fixes legacy 7-vs-5 mismatch); legacy values preserved on import. */
class Cities
{
    public const ALL = ['Agadir', 'Casablanca', 'Fes', 'Marrakech', 'Meknes', 'Oujda', 'Rabat', 'Tanger'];

    /**
     * Localized display label for a stored canonical city value.
     * Unknown legacy values are returned unchanged so imported data
     * is never hidden or rewritten.
     */
    public static function label(?string $city): string
    {
        if ($city === null || $city === '') {
            return '';
        }

        if (! in_array($city, self::ALL, true)) {
            return $city;
        }

        $label = __('app.cities.'.$city);

        return is_string($label) && $label !== 'app.cities.'.$city ? $label : $city;
    }
}
