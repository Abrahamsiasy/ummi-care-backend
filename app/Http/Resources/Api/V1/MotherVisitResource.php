<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MotherVisitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'visit_date' => $this->visit_date?->toDateString(),
            'visit_type' => $this->visit_type?->value,
            'clinic' => $this->facility?->name,
        ];
    }
}
