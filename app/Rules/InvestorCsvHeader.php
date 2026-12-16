<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * The uploaded CSV's first line must be exactly the expected columns, in order.
 * Names are trimmed and case-insensitive, and a leading UTF-8 BOM is ignored.
 */
class InvestorCsvHeader implements ValidationRule
{
    public const COLUMNS = ['investor_id', 'name', 'age', 'investment_amount', 'investment_date'];

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->headerOf($value) !== self::COLUMNS) {
            $fail('The :attribute must start with the header row '.implode(',', self::COLUMNS).'.');
        }
    }

    /**
     * @return list<string> The first line's column names, normalised, or [] if there isn't one.
     */
    private function headerOf(mixed $value): array
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return [];
        }

        // Read only the first line
        $header = $value->openFile()->fgetcsv(escape: '');

        if ($header === false) {
            return [];
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);

        return array_map(fn (?string $name): string => strtolower(trim((string) $name)), $header);
    }
}
