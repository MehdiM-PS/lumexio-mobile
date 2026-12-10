<?php

use App\Support\Money;

it('formats euros and Swiss francs with the symbol after the amount', function () {
    expect(Money::format(1234.5, 'EUR'))->toBe('1 234,50 €')
        ->and(Money::format(99, 'CHF', 0))->toBe('99 CHF');
});

it('formats pounds and dollars with the symbol before the amount', function () {
    expect(Money::format(1234.5, 'GBP'))->toBe('£1 234,50')
        ->and(Money::format(10, 'USD', 0))->toBe('$10')
        ->and(Money::format(10, 'CAD', 0))->toBe('$10');
});
