<?php

namespace Tests\Feature;

use App\Data\InvestorRow;
use App\Models\Investor;
use App\Services\InvestmentWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new InvestmentWriter)->write([
            new InvestorRow(1001, 'Ann Example', 30, 10000, '2024-01-01'),
            new InvestorRow(1001, 'Ann Example', 30, 20001, '2024-01-02'),
            new InvestorRow(1002, '=HYPERLINK("x")', 41, 1, '2024-01-01'),
        ]);
    }

    public function test_stats_endpoints(): void
    {
        $this->getJson('/api/stats/average-age')->assertOk()->assertExactJson(['data' => ['average_age' => 35.5]]);
        $this->getJson('/api/stats/average-investment')->assertOk()->assertExactJson(['data' => ['average_investment' => '100.01']]);
        $this->getJson('/api/stats/total-investments')->assertOk()->assertExactJson(['data' => ['total_investments' => 3]]);
    }

    public function test_lists_investors_with_their_total_invested(): void
    {
        $this->getJson('/api/investors')
            ->assertOk()
            ->assertJsonPath('data', [
                ['investor_id' => 1001, 'name' => 'Ann Example', 'age' => 30, 'total_invested' => '300.01'],
                ['investor_id' => 1002, 'name' => '=HYPERLINK("x")', 'age' => 41, 'total_invested' => '0.01'],
            ])
            ->assertJsonPath('meta.next_cursor', null);
    }

    public function test_paginates_investors_with_a_cursor(): void
    {
        Investor::insert(array_map(fn (int $id) => ['investor_id' => $id, 'name' => "Investor {$id}", 'age' => 40], range(2000, 2099)));

        $first = $this->getJson('/api/investors')->assertOk()->assertJsonCount(100, 'data');
        $next = $first->json('meta.next_cursor');

        $this->assertNotNull($next);
        $this->getJson("/api/investors?cursor={$next}")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.total_invested', '0.00');
    }

    public function test_downloads_investors_as_csv(): void
    {
        $response = $this->get('/api/investors?format=csv');

        $response->assertOk()->assertDownload('investors.csv');
        $this->assertSame(
            "investor_id,name,age,total_invested\n1001,\"Ann Example\",30,300.01\n1002,\"'=HYPERLINK(\"\"x\"\")\",41,0.01\n",
            $response->streamedContent(),
        );
    }
}
