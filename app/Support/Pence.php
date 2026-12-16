<?php

namespace App\Support;

final class Pence
{
    /**
     * Parse pounds with up to 2 decimal places into pence: "328085.43" → 32808543.
     * Null if it isn't a plain unsigned decimal.
     */
    public static function fromPounds(string $pounds): ?int
    {
        // No leading zeros except a lone 0 (0.50). Max 16 digits so the pence fit in a PHP int.
        if (! preg_match('/^(0|[1-9]\d{0,15})(?:\.(\d{1,2}))?$/', $pounds, $amount)) {
            return null;
        }

        // String maths, not floats: (int) (0.29 * 100) is 28.
        return (int) $amount[1] * 100 + (int) str_pad($amount[2] ?? '', 2, '0');
    }

    /**
     * Format pence as pounds with 2 decimal places: 32808543 → "328085.43".
     * Integer maths and a string, so no float rounding on the way out.
     */
    public static function toPounds(int $pence): string
    {
        return sprintf('%d.%02d', intdiv($pence, 100), $pence % 100);
    }
}
