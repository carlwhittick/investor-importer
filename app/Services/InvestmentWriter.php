<?php

namespace App\Services;

use App\Data\InvestorRow;
use App\Models\Investment;
use App\Models\Investor;
use Illuminate\Support\Facades\DB;

class InvestmentWriter
{
    /**
     * Save one batch of rows in a single transaction. The last row wins: for an
     * investor's name and age, and for the amount on a repeated investor and date.
     *
     * Keep batches under ~10,000 rows: MySQL allows 65,535 placeholders per statement.
     *
     * @param  list<InvestorRow>  $rows
     */
    public function write(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        DB::transaction(function () use ($rows) {
            // Keyed so later rows replace earlier ones before anything reaches MySQL.
            $investors = [];

            foreach ($rows as $row) {
                $investors[$row->investorId] = ['investor_id' => $row->investorId, 'name' => $row->name, 'age' => $row->age];
            }

            Investor::upsert(array_values($investors), ['investor_id'], ['name', 'age']);

            // investments.investor_id points at investors.id, not the CSV's ID.
            $ids = Investor::whereIn('investor_id', array_keys($investors))->pluck('id', 'investor_id');

            $investments = [];

            foreach ($rows as $row) {
                $investments[$row->investorId.'|'.$row->investedOn] = [
                    'investor_id' => $ids[$row->investorId],
                    'amount' => $row->amountPence,
                    'invested_on' => $row->investedOn,
                ];
            }

            Investment::upsert(array_values($investments), ['investor_id', 'invested_on'], ['amount']);
        });
    }
}
