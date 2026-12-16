<?php

namespace App\Http\Resources;

use App\Support\Pence;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvestorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'investor_id' => $this->investor_id,
            'name' => $this->name,
            'age' => $this->age,
            'total_invested' => Pence::toPounds((int) $this->total_invested),
        ];
    }
}
