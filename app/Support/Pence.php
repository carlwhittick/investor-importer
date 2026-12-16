<?php

namespace App\Support;

use Money\Currencies\ISOCurrencies;
use Money\Formatter\DecimalMoneyFormatter;
use Money\Money;

final class Pence
{
    private static ?DecimalMoneyFormatter $formatter = null;

    /**
     * Format pence as pounds with 2 decimal places: 32808543 → "328085.43".
     * A string, so no float rounding on the way out either.
     */
    public static function toPounds(int $pence): string
    {
        self::$formatter ??= new DecimalMoneyFormatter(new ISOCurrencies);

        return self::$formatter->format(Money::GBP($pence));
    }
}
