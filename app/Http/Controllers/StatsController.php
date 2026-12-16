<?php

namespace App\Http\Controllers;

use App\Services\StatisticsService;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    public function __construct(private StatisticsService $statistics) {}

    public function averageAge(): JsonResponse
    {
        return response()->json(['data' => ['average_age' => $this->statistics->averageAge()]]);
    }

    public function averageInvestment(): JsonResponse
    {
        return response()->json(['data' => ['average_investment' => $this->statistics->averageInvestment()]]);
    }

    public function totalInvestments(): JsonResponse
    {
        return response()->json(['data' => ['total_investments' => $this->statistics->totalInvestments()]]);
    }
}
