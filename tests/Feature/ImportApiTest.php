<?php

namespace Tests\Feature;

use App\Jobs\ImportInvestorsJob;
use App\Models\Import;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ImportApiTest extends TestCase
{
    use RefreshDatabase;

    private const CSV = "investor_id,name,age,investment_amount,investment_date\n1001,Daniel Nelson,28,328085.43,13-11-2024\n";

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
        Queue::fake();
    }

    public function test_accepts_a_csv_and_queues_the_import(): void
    {
        $response = $this->postJson('/api/imports', ['file' => UploadedFile::fake()->createWithContent('investors.csv', self::CSV)]);

        $import = Import::sole();

        $response->assertAccepted()
            ->assertHeader('Location', route('imports.show', $import))
            ->assertJsonPath('data.id', $import->id)
            ->assertJsonPath('data.status', 'queued');
        Storage::assertExists($import->path);
        Queue::assertPushed(ImportInvestorsJob::class, fn (ImportInvestorsJob $job) => $job->import->is($import));
    }

    #[DataProvider('invalidUploads')]
    public function test_rejects_invalid_uploads(?string $name, string $content): void
    {
        $data = $name === null ? [] : ['file' => UploadedFile::fake()->createWithContent($name, $content)];

        $this->postJson('/api/imports', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertSame(0, Import::count());
        Queue::assertNothingPushed();
    }

    public function test_shows_an_imports_status_and_counts(): void
    {
        $import = Import::create(['path' => 'imports/x.csv', 'status' => 'completed', 'rows_imported' => 4, 'rows_skipped' => 21]);

        $this->getJson("/api/imports/{$import->id}")
            ->assertOk()
            ->assertJson(['data' => [
                'id' => $import->id,
                'status' => 'completed',
                'rows_imported' => 4,
                'rows_skipped' => 21,
                'rows_total' => 25,
            ]]);
    }

    public function test_unknown_import_is_not_found(): void
    {
        $this->getJson('/api/imports/01a27e4d-61cc-7522-84b5-b87eef0028be')->assertNotFound();
        $this->getJson('/api/imports/not-a-uuid')->assertNotFound();
    }

    public static function invalidUploads(): array
    {
        return [
            'no file' => [null, ''],
            'wrong extension' => ['investors.pdf', self::CSV],
            'wrong header' => ['investors.csv', "id,name,age,amount,date\n1001,Daniel Nelson,28,328085.43,13-11-2024\n"],
            'empty file' => ['investors.csv', ''],
        ];
    }
}
