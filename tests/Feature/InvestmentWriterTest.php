<?php

namespace Tests\Feature;

use App\Data\InvestorRow;
use App\Models\Investment;
use App\Models\Investor;
use App\Services\InvestmentWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestmentWriterTest extends TestCase
{
    use RefreshDatabase;

    public function test_saves_investors_and_their_investments(): void
    {
        (new InvestmentWriter)->write([
            new InvestorRow(1001, 'Ann Example', 40, 10000, '2024-02-01'),
            new InvestorRow(1001, 'Ann Example', 40, 30000, '2024-02-02'),
            new InvestorRow(1002, 'Bob Example', 50, 40000, '2024-02-01'),
        ]);

        $ann = Investor::firstWhere('investor_id', 1001);

        $this->assertSame(2, Investor::count());
        $this->assertSame(['Ann Example', 40], [$ann->name, $ann->age]);
        $this->assertSame([10000, 30000], Investment::where('investor_id', $ann->id)->orderBy('invested_on')->pluck('amount')->all());
        $this->assertSame(3, Investment::count());
    }

    public function test_last_row_wins_within_a_batch(): void
    {
        (new InvestmentWriter)->write([
            new InvestorRow(1001, 'Ann Example', 40, 10000, '2024-02-01'),
            new InvestorRow(1001, 'Ann Changed', 41, 20000, '2024-02-01'),
        ]);

        $this->assertSame(1, Investment::count());
        $this->assertSame(20000, Investment::first()->amount);
        $this->assertSame(['Ann Changed', 41], [Investor::first()->name, Investor::first()->age]);
    }

    public function test_a_later_batch_updates_instead_of_duplicating(): void
    {
        $writer = new InvestmentWriter;
        $writer->write([new InvestorRow(1001, 'Ann Example', 40, 10000, '2024-02-01')]);
        $writer->write([new InvestorRow(1001, 'Ann Changed', 41, 20000, '2024-02-01')]);

        $this->assertSame(1, Investor::count());
        $this->assertSame(1, Investment::count());
        $this->assertSame(20000, Investment::first()->amount);
        $this->assertSame('Ann Changed', Investor::first()->name);
    }
}
