<?php

namespace Tests\Unit;

use App\Services\InvestorCsvReader;
use PHPUnit\Framework\TestCase;

class InvestorCsvReaderTest extends TestCase
{
    public function test_skips_the_header_and_blank_lines(): void
    {
        $rows = $this->read("investor_id,name,age,investment_amount,investment_date\n\n1001,Ann,40,1.00,01-01-2024\n\n\n1002,Bob,50,2.00,02-01-2024\n");

        $this->assertSame([
            ['1001', 'Ann', '40', '1.00', '01-01-2024'],
            ['1002', 'Bob', '50', '2.00', '02-01-2024'],
        ], $rows);
    }

    public function test_handles_crlf_line_endings_and_no_trailing_newline(): void
    {
        $rows = $this->read("investor_id,name,age,investment_amount,investment_date\r\n1001,Ann,40,1.00,01-01-2024\r\n1002,Bob,50,2.00,02-01-2024");

        $this->assertSame([
            ['1001', 'Ann', '40', '1.00', '01-01-2024'],
            ['1002', 'Bob', '50', '2.00', '02-01-2024'],
        ], $rows);
    }

    public function test_keeps_quoted_fields_with_newlines_and_backslashes_intact(): void
    {
        $rows = $this->read("investor_id,name,age,investment_amount,investment_date\n1001,\"Jane\nDoe\",40,1.00,01-01-2024\n1002,\"C:\\\",50,2.00,02-01-2024\n");

        $this->assertSame([
            ['1001', "Jane\nDoe", '40', '1.00', '01-01-2024'],
            // With fgetcsv()'s default escape character (a backslash), \" reads as an escaped quote and swallows the rest of the row.
            ['1002', 'C:\\', '50', '2.00', '02-01-2024'],
        ], $rows);
    }

    public function test_reads_every_record_in_the_invalid_rows_fixture(): void
    {
        // 26 records after the header, one of them a blank line.
        $this->assertCount(25, iterator_to_array((new InvestorCsvReader)->rows(__DIR__.'/../Fixtures/invalid_rows.csv'), false));
    }

    /**
     * @return list<list<string|null>>
     */
    private function read(string $csv): array
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $csv);

        $rows = iterator_to_array((new InvestorCsvReader)->rows($path), false);
        unlink($path);

        return $rows;
    }
}
