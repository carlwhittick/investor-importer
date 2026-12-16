<?php

namespace Tests\Unit;

use App\Rules\InvestorCsvHeader;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InvestorCsvHeaderTest extends TestCase
{
    #[DataProvider('headers')]
    public function test_checks_the_header_row(string $csv, bool $valid): void
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $csv);

        $failed = false;
        (new InvestorCsvHeader)->validate('file', new UploadedFile($path, 'investors.csv', test: true), function () use (&$failed) {
            $failed = true;
        });
        unlink($path);

        $this->assertSame($valid, ! $failed);
    }

    public static function headers(): array
    {
        $row = "\n1001,Daniel Nelson,28,328085.43,13-11-2024\n";

        return [
            'exact' => ['investor_id,name,age,investment_amount,investment_date'.$row, true],
            'BOM' => ["\xEF\xBB\xBFinvestor_id,name,age,investment_amount,investment_date".$row, true],
            'case and whitespace' => [' Investor_ID ,NAME,Age , investment_amount,Investment_Date'.$row, true],
            'header only' => ['investor_id,name,age,investment_amount,investment_date', true],
            'wrong order' => ['name,investor_id,age,investment_amount,investment_date'.$row, false],
            'missing column' => ['investor_id,name,age,investment_amount'.$row, false],
            'extra column' => ['investor_id,name,age,investment_amount,investment_date,notes'.$row, false],
            'semicolon delimited' => ['investor_id;name;age;investment_amount;investment_date'.$row, false],
            'no header, data first' => [ltrim($row), false],
            'empty file' => ['', false],
        ];
    }
}
