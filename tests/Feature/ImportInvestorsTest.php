<?php

namespace Tests\Feature;

use App\Jobs\ImportInvestorsJob;
use App\Models\Import;
use App\Models\Investment;
use App\Models\Investor;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ImportInvestorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
    }

    public function test_imports_valid_rows_and_skips_invalid_ones(): void
    {
        $import = $this->import('invalid_rows.csv');

        $this->assertSame(['completed', 4, 21], [$import->status, $import->rows_imported, $import->rows_skipped]);
        $this->assertSame(4, Investor::count());
        $this->assertSame(4, Investment::count());
        Storage::assertMissing($import->path);
    }

    public function test_last_row_wins_for_duplicates(): void
    {
        $import = $this->import('duplicates.csv');

        $this->assertSame(['completed', 5, 0], [$import->status, $import->rows_imported, $import->rows_skipped]);
        $this->assertSame(
            [[1001, 'Ann Example', 40], [1002, 'Robert Example', 51]],
            Investor::orderBy('investor_id')->get()->map(fn (Investor $i) => [$i->investor_id, $i->name, $i->age])->all(),
        );
        $this->assertSame(4, Investment::count());
        $ann = Investor::firstWhere('investor_id', 1001);
        $this->assertSame(20000, Investment::where('investor_id', $ann->id)->whereDate('invested_on', '2024-02-01')->value('amount'));
    }

    public function test_uploading_the_same_file_again_creates_nothing_new(): void
    {
        $this->import('duplicates.csv');
        $this->import('duplicates.csv');

        $this->assertSame(2, Investor::count());
        $this->assertSame(4, Investment::count());
    }

    public function test_marks_the_import_failed_when_the_file_is_missing(): void
    {
        $import = Import::create(['path' => 'imports/missing.csv', 'status' => 'queued']);

        try {
            ImportInvestorsJob::dispatch($import);
            $this->fail('Expected the import to throw.');
        } catch (RuntimeException) {
            $this->assertSame('failed', $import->fresh()->status);
        }
    }

    private function import(string $fixture): Import
    {
        $file = new UploadedFile(base_path("tests/Fixtures/{$fixture}"), $fixture, test: true);

        return app(ImportService::class)->start($file)->fresh();
    }
}
