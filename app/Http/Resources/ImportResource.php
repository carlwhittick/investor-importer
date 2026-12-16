<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'rows_imported' => $this->rows_imported,
            'rows_skipped' => $this->rows_skipped,
            'rows_total' => $this->rows_imported + $this->rows_skipped,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
