<?php

namespace App\Services;

use App\Jobs\ImportInvestorsJob;
use App\Models\Import;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ImportService
{
    /**
     * Store the uploaded CSV and queue it for import.
     */
    public function start(UploadedFile $file): Import
    {
        // Streamed to storage, never read into memory.
        $path = $file->store('imports');

        if ($path === false) {
            throw new RuntimeException('Could not store the uploaded file.');
        }

        try {
            $import = Import::create(['path' => $path, 'status' => 'queued']);
        } catch (Throwable $e) {
            Storage::delete($path);

            throw $e;
        }

        ImportInvestorsJob::dispatch($import);

        return $import;
    }
}
