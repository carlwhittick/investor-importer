<?php

namespace App\Services;

use App\Models\Investment;
use App\Models\Investor;
use App\Support\Pence;

/**
 * Aggregates run in MySQL; rows are never loaded into PHP.
 */
class StatisticsService
{
    /**
     * Average age across all investors, to 2 decimal places, or null if there are none.
     */
    public function averageAge(): ?float
    {
        $average = Investor::avg('age');

        if ($average === null) {
            return null;
        }

        return round((float) $average, 2);
    }

    /**
     * Mean amount across all investments, in pounds, or null if there are none.
     */
    public function averageInvestment(): ?string
    {
        $averagePence = Investment::avg('amount');

        if ($averagePence === null) {
            return null;
        }

        return Pence::toPounds((int) round((float) $averagePence));
    }

    public function totalInvestments(): int
    {
        return Investment::count();
    }
}
