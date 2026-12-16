<?php

namespace Tests\Feature;

use App\Data\InvestorRow;
use App\Services\InvestmentWriter;
use App\Services\StatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatisticsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_aggregates_known_data(): void
    {
        (new InvestmentWriter)->write([
            new InvestorRow(1001, 'Ann', 30, 10000, '2024-01-01'),
            new InvestorRow(1001, 'Ann', 30, 20001, '2024-01-02'),
            new InvestorRow(1002, 'Bob', 41, 1, '2024-01-01'),
        ]);

        $stats = new StatisticsService;

        $this->assertSame(35.5, $stats->averageAge());
        // (10000 + 20001 + 1) / 3 = 10000.67 pence, rounded to 10001.
        $this->assertSame('100.01', $stats->averageInvestment());
        $this->assertSame(3, $stats->totalInvestments());
    }

    public function test_handles_an_empty_database(): void
    {
        $stats = new StatisticsService;

        $this->assertNull($stats->averageAge());
        $this->assertNull($stats->averageInvestment());
        $this->assertSame(0, $stats->totalInvestments());
    }
}
