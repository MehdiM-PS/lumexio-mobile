<?php

namespace App\Support;

use App\Models\LocalState;

/**
 * Formats amounts in a shop's currency the way the web app does (App\Support\Currency on the
 * web): French grouping, the symbol after the amount for EUR and CHF, before it for GBP, USD
 * and CAD. Without a code the selected shop's currency is used, else EUR.
 */
class Money
{
    private const SYMBOLS = [
        'EUR' => '€',
        'GBP' => '£',
        'USD' => '$',
        'CAD' => '$',
        'CHF' => 'CHF',
    ];

    private const SYMBOL_AFTER = [
        'EUR' => true,
        'GBP' => false,
        'USD' => false,
        'CAD' => false,
        'CHF' => true,
    ];

    public static function format(float|int|string|null $amount, ?string $currencyCode = null, int $decimals = 2): string
    {
        $code = strtoupper($currencyCode ?: (LocalState::current()->shop_currency ?: 'EUR'));
        $symbol = self::SYMBOLS[$code] ?? $code;
        $number = number_format((float) $amount, $decimals, ',', ' ');

        return (self::SYMBOL_AFTER[$code] ?? true)
            ? "{$number} {$symbol}"
            : "{$symbol}{$number}";
    }
}
