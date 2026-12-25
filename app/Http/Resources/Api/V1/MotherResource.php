<?php

namespace App\Http\Resources\Api\V1;

use App\Services\Api\SyncSerializer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MotherResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $canSensitive = $user?->can('health.view_sensitive') ?? false;
        $data = app(SyncSerializer::class)->record($this->resource, $user, $canSensitive);
        $restricted = 0;

        if ($this->relationLoaded('conditions')) {
            $rows = [];
            foreach ($this->conditions as $row) {
                if ($row->is_restricted && ! $canSensitive) {
                    $restricted++;

                    continue;
                }
                $rows[] = app(SyncSerializer::class)->record($row, $user, $canSensitive);
            }
            $data['conditions'] = $rows;
        }
        if ($this->relationLoaded('medications')) {
            $rows = [];
            foreach ($this->medications as $row) {
                if ($row->is_restricted && ! $canSensitive) {
                    $restricted++;

                    continue;
                }
                $rows[] = app(SyncSerializer::class)->record($row, $user, $canSensitive);
            }
            $data['medications'] = $rows;
        }

        $data['restricted_count'] = $restricted;

        return $data;
    }
}
