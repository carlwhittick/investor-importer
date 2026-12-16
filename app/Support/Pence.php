<?php

namespace App\Support;

final class Pence
{
    /**
     * Format pence as pounds with 2 decimal places: 32808543 → "328085.43".
     * Integer maths and a string, so no float rounding on the way out.
     */
    public static function toPounds(int $pence): string
    {
        return sprintf('%d.%02d', intdiv($pence, 100), $pence % 100);
    }
}
