<?php

namespace App\Support;

use NumberFormatter;

/**
 * Locale-aware display formatting (Stage 7 i18n).
 *
 * Money is always Moroccan dirham (MAD); only the presentation follows the
 * active UI locale: fr_MA / ar_MA / en_MA. Arabic uses the word درهم as the
 * currency symbol instead of ICU's abbreviated د.م. for readability.
 */
class Format
{
    private const LOCALES = [
        'fr' => 'fr_MA',
        'ar' => 'ar_MA',
        'en' => 'en_MA',
    ];

    public static function money(float|int|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);

        if (class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter(self::intlLocale(), NumberFormatter::CURRENCY);
            if (app()->getLocale() === 'ar') {
                $formatter->setSymbol(NumberFormatter::CURRENCY_SYMBOL, 'درهم');
            }
            $formatted = $formatter->formatCurrency($value, 'MAD');
            if ($formatted !== false) {
                return $formatted;
            }
        }

        // Fallback when ext-intl is unavailable: keep a readable MAD amount.
        return number_format($value, 2, '.', ' ').' MAD';
    }

    public static function number(float|int|string|null $value, int $decimals = 0): string
    {
        $number = (float) ($value ?? 0);

        if (class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter(self::intlLocale(), NumberFormatter::DECIMAL);
            $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
            $formatted = $formatter->format($number);
            if ($formatted !== false) {
                return $formatted;
            }
        }

        return number_format($number, $decimals, '.', ' ');
    }

    public static function rating(float|int|string|null $value): string
    {
        return self::number($value, 1);
    }

    private static function intlLocale(): string
    {
        return self::LOCALES[app()->getLocale()] ?? self::LOCALES['fr'];
    }
}
