<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MotherTipResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'week_number' => $this->week_number,
            'audience' => $this->audience?->value,
            'body' => $this->body,
            'language_code' => $this->language_code,
        ];
    }
}
