<?php

namespace App\Http\Controllers;

use App\Http\Resources\InvestorResource;
use App\Models\Investor;
use App\Support\Pence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvestorController extends Controller
{
    /**
     * Every investor with their age and total invested: paginated JSON, or the
     * whole list as a streamed CSV with ?format=csv.
     */
    public function index(Request $request): AnonymousResourceCollection|StreamedResponse
    {
        $investors = Investor::query()->withSum('investments as total_invested', 'amount');

        if ($request->query('format') === 'csv') {
            return $this->csv($investors);
        }

        // Cursor, not page numbers: OFFSET gets slower the deeper you page.
        return InvestorResource::collection($investors->cursorPaginate(100));
    }

    /**
     * @param  Builder<Investor>  $investors
     */
    private function csv(Builder $investors): StreamedResponse
    {
        return response()->streamDownload(function () use ($investors) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['investor_id', 'name', 'age', 'total_invested'], escape: '');

            // Loaded 1,000 at a time, so memory stays flat however many investors there are.
            foreach ($investors->lazyById(1000) as $investor) {
                fputcsv($out, [
                    $investor->investor_id,
                    $this->safeCell($investor->name),
                    $investor->age,
                    Pence::toPounds((int) $investor->total_invested),
                ], escape: '');
            }

            fclose($out);
        }, 'investors.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Stop spreadsheets running a name like =HYPERLINK(...) as a formula.
     */
    private function safeCell(string $value): string
    {
        if (preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
