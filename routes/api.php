<?php

use App\Http\Controllers\ImportController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\StatsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::apiResource('imports', ImportController::class)->only(['store', 'show']);

Route::get('investors', [InvestorController::class, 'index'])->name('investors.index');

Route::prefix('stats')->controller(StatsController::class)->group(function () {
    Route::get('average-age', 'averageAge');
    Route::get('average-investment', 'averageInvestment');
    Route::get('total-investments', 'totalInvestments');
});
