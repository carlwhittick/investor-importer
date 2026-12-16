<?php

namespace App\Jobs;

use App\Models\Import;
use App\Services\InvestmentWriter;
use App\Services\InvestorCsvReader;
use App\Services\InvestorRowParser;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ImportInvestorsJob implements ShouldQueue
{
    use Queueable;

    private const BATCH_SIZE = 5000;

    // Big files take a while.
    // 1M rows takes ~45 s, so the 100 MB upload limit (~2M rows) finishes well under 10 min.
    // devenv.nix passes the same value to queue:listen.
    public int $timeout = 600;

    // No automatic retry
    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(public Import $import) {}

    /**
     * Execute the job.
     */
    public function handle(InvestorCsvReader $reader, InvestorRowParser $parser, InvestmentWriter $writer): void
    {
        $this->import->update(['status' => 'processing']);

        $batch = [];
        $imported = 0;
        $skipped = 0;

        foreach ($reader->rows(Storage::path($this->import->path)) as $fields) {
            $row = $parser->parse($fields);

            if (is_string($row)) {
                $skipped++;

                continue;
            }

            $batch[] = $row;

            if (count($batch) === self::BATCH_SIZE) {
                $writer->write($batch);
                $imported += count($batch);
                $batch = [];
                $this->import->update(['rows_imported' => $imported, 'rows_skipped' => $skipped]);
            }
        }

        $writer->write($batch);
        $imported += count($batch);

        $this->import->update(['status' => 'completed', 'rows_imported' => $imported, 'rows_skipped' => $skipped]);

        Storage::delete($this->import->path);
    }

    /**
     * Handle a job failure. Laravel already logs the exception.
     */
    public function failed(): void
    {
        $this->import->update(['status' => 'failed']);

        // No retries, so the file is no use any more.
        Storage::delete($this->import->path);
    }
}
