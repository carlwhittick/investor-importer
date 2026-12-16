<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreImportRequest;
use App\Http\Resources\ImportResource;
use App\Models\Import;
use App\Services\ImportService;
use Illuminate\Http\JsonResponse;

class ImportController extends Controller
{
    /**
     * Accept a CSV upload and queue it for import.
     */
    public function store(StoreImportRequest $request, ImportService $imports): JsonResponse
    {
        $import = $imports->start($request->file('file'));

        // Poll the Location URL.
        return ImportResource::make($import)
            ->response()
            ->setStatusCode(202)
            ->header('Location', route('imports.show', $import));
    }

    /**
     * Show an import's status and row counts.
     */
    public function show(Import $import): ImportResource
    {
        return ImportResource::make($import);
    }
}
