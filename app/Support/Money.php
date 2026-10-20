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
        'CAD' => 'CA$',
    ];

    public static function symbol(?string $currency = null): string
    {
        $currency ??= LocalState::current()->active_shop_currency;

        return self::SYMBOLS[strtoupper((string) $currency)] ?? (string) $currency;
    }

    public static function format(float|int|string|null $amount, int $decimals = 2): string
    {
        return number_format((float) $amount, $decimals, ',', ' ').' '.self::symbol();
    }
}
