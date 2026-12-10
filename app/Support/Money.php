<?php

namespace App\Support;

use App\Models\LocalState;

/**
 * Formats amounts in the active shop's currency (cached on LocalState from
 * ShopResource.currency). No conversion: the API already returns amounts in
 * the shop's own currency.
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

    public static function symbol(?string $currency = null): string
    {
        $currency ??= LocalState::current()->active_shop_currency;

        return self::SYMBOLS[strtoupper((string) $currency)] ?? (string) $currency;
    }

    /** Currencies whose symbol goes before the amount, as the web's App\Support\Currency. */
    private const PREFIXED = ['GBP', 'USD', 'CAD'];

    public static function format(float|int|string|null $amount, int $decimals = 2): string
    {
        $number = number_format((float) $amount, $decimals, ',', ' ');
        $currency = strtoupper((string) LocalState::current()->active_shop_currency);

        if (in_array($currency, self::PREFIXED, true)) {
            return self::symbol().$number;
        }

        return $number.' '.self::symbol();
    }
}
