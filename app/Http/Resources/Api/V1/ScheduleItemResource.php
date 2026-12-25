<?php

namespace App\Http\Resources\Api\V1;

use App\Services\Api\SyncSerializer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return app(SyncSerializer::class)->record(
            $this->resource,
            $request->user(),
            $request->user()?->can('health.view_sensitive') ?? false,
        );
    }
}
