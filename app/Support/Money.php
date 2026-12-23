<?php

namespace App\Support;

class Money
{
    /**
     * Convert a user-entered decimal amount into integer cents.
     */
    public static function toCents(string|int|float|null $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        return (int) round(((float) $amount) * 100);
    }

    /**
     * Format integer cents as a human-readable monetary amount.
     */
    public static function format(int $cents, string $currency = 'MXN'): string
    {
        return number_format($cents / 100, 2, '.', ',').' '.$currency;
    }
}
