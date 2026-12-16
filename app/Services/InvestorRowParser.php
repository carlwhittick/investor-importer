<?php

namespace App\Services;

use App\Data\InvestorRow;

/**
 * Validate and parse a single row. Raw PHP to save overhead of Laravel's validation library.
 */
class InvestorRowParser
{
    /**
     * @param  string|null  $today  Y-m-d to treat as today; defaults to the current date. Lets tests pin the date.
     */
    public function __construct(private readonly ?string $today = null) {}

    /**
     * @param  list<string|null>  $fields  Raw fields from fgetcsv(), untrimmed.
     * @return InvestorRow|string The parsed row, or why it's invalid.
     */
    public function parse(array $fields): InvestorRow|string
    {
        if (count($fields) !== 5) {
            return 'Expected 5 columns';
        }

        [$investorId, $fullName, $age, $investmentAmount, $investmentDate] = array_map(trim(...), $fields);

        // Max 18 digits: longer IDs don't fit a PHP int and would silently become PHP_INT_MAX.
        if (! ctype_digit($investorId) || $investorId[0] === '0' || strlen($investorId) > 18) {
            return 'Invalid investor ID';
        }

        if (! mb_check_encoding($fullName, 'UTF-8')) {
            return 'Name is not valid UTF-8';
        }

        // Strip invisible formatting characters: zero-width spaces, right-to-left overrides, soft hyphens.
        $fullName = trim(preg_replace('/\p{Cf}/u', '', $fullName));

        if ($fullName === '' || mb_strlen($fullName) > 255 || preg_match('/[\x00-\x1F\x7F]/', $fullName)) {
            return 'Invalid name';
        }

        if (! ctype_digit($age) || $age[0] === '0' || $age < 18 || $age > 120) {
            return 'Invalid age';
        }

        // No leading zeros except a lone 0 (0.50). Max 16 digits so the pence fit in a PHP int.
        if (! preg_match('/^(0|[1-9]\d{0,15})(?:\.(\d{1,2}))?$/', $investmentAmount, $amount)) {
            return 'Invalid investment amount';
        }

        // String maths, not floats: (int) (0.29 * 100) is 28.
        $pence = (int) $amount[1] * 100 + (int) str_pad($amount[2] ?? '', 2, '0');

        if ($pence === 0) {
            return 'Investment amount must be more than 0';
        }

        if (! preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $investmentDate, $date)
            || ! checkdate((int) $date[2], (int) $date[1], (int) $date[3])) {
            return 'Invalid investment date';
        }

        // Convert to Y-m-d
        $investedOn = "{$date[3]}-{$date[2]}-{$date[1]}";

        if ($investedOn > ($this->today ?? date('Y-m-d'))) {
            return 'Investment date is in the future';
        }

        return new InvestorRow((int) $investorId, $fullName, (int) $age, $pence, $investedOn);
    }
}
