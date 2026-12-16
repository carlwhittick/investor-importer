<?php

namespace Tests\Unit;

use App\Data\InvestorRow;
use App\Services\InvestorRowParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InvestorRowParserTest extends TestCase
{
    // Pinned so the today/tomorrow cases can't flip at midnight.
    private const TODAY = '2025-06-15';

    /**
     * @param  list<string|null>  $fields
     */
    #[DataProvider('validRows')]
    public function test_parses_valid_rows(array $fields, InvestorRow $expected): void
    {
        $this->assertEquals($expected, (new InvestorRowParser(self::TODAY))->parse($fields));
    }

    /**
     * @param  list<string|null>  $fields
     */
    #[DataProvider('invalidRows')]
    public function test_rejects_invalid_rows(array $fields): void
    {
        $this->assertIsString((new InvestorRowParser(self::TODAY))->parse($fields));
    }

    public static function validRows(): array
    {
        return [
            'sample row' => [['1001', 'Daniel Nelson', '28', '328085.43', '13-11-2024'], new InvestorRow(1001, 'Daniel Nelson', 28, 32808543, '2024-11-13')],
            'one decimal place' => [['1002', 'Mr. Zachary Hart', '28', '65339.2', '22-02-2025'], new InvestorRow(1002, 'Mr. Zachary Hart', 28, 6533920, '2025-02-22')],
            'pence only' => [['1003', 'A', '30', '0.29', '01-01-2024'], new InvestorRow(1003, 'A', 30, 29, '2024-01-01')],
            'smallest amount' => [['1003', 'A', '30', '0.01', '01-01-2024'], new InvestorRow(1003, 'A', 30, 1, '2024-01-01')],
            'pounds part is a lone zero' => [['1003', 'A', '30', '0.50', '01-01-2024'], new InvestorRow(1003, 'A', 30, 50, '2024-01-01')],
            'invisible characters stripped from name' => [['1008', "\u{200B}Evil\u{202E}Name\u{00AD}", '40', '1.00', '01-01-2024'], new InvestorRow(1008, 'EvilName', 40, 100, '2024-01-01')],
            'longest id' => [['999999999999999999', 'A', '40', '1.00', '01-01-2024'], new InvestorRow(999999999999999999, 'A', 40, 100, '2024-01-01')],
            'whole pounds' => [['1003', 'A', '30', '100', '01-01-2024'], new InvestorRow(1003, 'A', 30, 10000, '2024-01-01')],
            'youngest age' => [['1004', 'A', '18', '1.00', '01-01-2024'], new InvestorRow(1004, 'A', 18, 100, '2024-01-01')],
            'oldest age' => [['1004', 'A', '120', '1.00', '01-01-2024'], new InvestorRow(1004, 'A', 120, 100, '2024-01-01')],
            'name with accent, apostrophe and hyphen' => [['1005', "Siobhán O'Brien-Smith", '40', '1.00', '01-01-2024'], new InvestorRow(1005, "Siobhán O'Brien-Smith", 40, 100, '2024-01-01')],
            'padded fields are trimmed' => [['  1006 ', '  Padded Name  ', ' 45 ', ' 1500.50 ', ' 10-10-2024 '], new InvestorRow(1006, 'Padded Name', 45, 150050, '2024-10-10')],
            'today' => [['1007', 'A', '40', '1.00', '15-06-2025'], new InvestorRow(1007, 'A', 40, 100, self::TODAY)],
        ];
    }

    public static function invalidRows(): array
    {
        $row = fn (array $overrides): array => array_values(array_replace(['1001', 'Valid Name', '40', '1000.00', '06-05-2024'], $overrides));

        return [
            'too few columns' => [['1001', 'Valid Name', '40']],
            'too many columns' => [['1001', 'Valid Name', '40', '1000.00', '06-05-2024', 'extra']],
            'blank line' => [[null]],

            'id blank' => [$row([0 => ''])],
            'id leading zero' => [$row([0 => '007'])],
            'id zero' => [$row([0 => '0'])],
            'id negative' => [$row([0 => '-5'])],
            'id not a number' => [$row([0 => 'abc'])],
            'id too long for an int' => [$row([0 => '9999999999999999999'])],

            'name blank' => [$row([1 => ''])],
            'name only spaces' => [$row([1 => '   '])],
            'name with newline' => [$row([1 => "Jane\nDoe"])],
            'name with tab' => [$row([1 => "Jane\tDoe"])],
            'name too long' => [$row([1 => str_repeat('a', 256)])],
            'name not UTF-8' => [$row([1 => "Siobh\xE1n"])],
            'name only invisible characters' => [$row([1 => "\u{200B}\u{200D}"])],

            'age blank' => [$row([2 => ''])],
            'age 17' => [$row([2 => '17'])],
            'age 121' => [$row([2 => '121'])],
            'age not a number' => [$row([2 => 'abc'])],
            'age not whole' => [$row([2 => '30.5'])],
            'age leading zero' => [$row([2 => '018'])],

            'amount blank' => [$row([3 => ''])],
            'amount zero' => [$row([3 => '0'])],
            'amount zero pence' => [$row([3 => '0.00'])],
            'amount negative' => [$row([3 => '-5'])],
            'amount three decimals' => [$row([3 => '1.234'])],
            'amount with symbol and comma' => [$row([3 => '£1,000.00'])],
            'amount scientific' => [$row([3 => '1e5'])],
            'amount leading zeros' => [$row([3 => '000100.5'])],
            'amount too big for an int' => [$row([3 => '10000000000000000'])],

            'date blank' => [$row([4 => ''])],
            'date impossible' => [$row([4 => '31-02-2025'])],
            'date not zero padded' => [$row([4 => '5-1-2024'])],
            'date ISO format' => [$row([4 => '2025-01-05'])],
            'date tomorrow' => [$row([4 => '16-06-2025'])],
        ];
    }
}
