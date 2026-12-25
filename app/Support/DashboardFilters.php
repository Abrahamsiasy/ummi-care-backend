<?php

namespace App\Support;

use Illuminate\Http\Request;

class DashboardFilters
{
    public function __construct(
        public string $from,
        public string $to,
        public ?int $facilityId = null,
        public ?int $areaId = null,
        public ?string $format = null,
        public ?string $month = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $today = Today::date();
        $from = $request->filled('from')
            ? Today::parse($request->string('from')->toString())->toDateString()
            : $today->startOfMonth()->toDateString();
        $to = $request->filled('to')
            ? Today::parse($request->string('to')->toString())->toDateString()
            : $today->endOfMonth()->toDateString();

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return new self(
            $from,
            $to,
            $request->filled('facility_id') ? $request->integer('facility_id') : null,
            $request->filled('area_id') ? $request->integer('area_id') : null,
            $request->filled('format') ? $request->string('format')->toString() : null,
            $request->filled('month') ? $request->string('month')->toString() : null,
        );
    }

    public static function forMonth(string $month): self
    {
        $start = Today::parse($month.'-01');

        return new self(
            $start->startOfMonth()->toDateString(),
            $start->endOfMonth()->toDateString(),
            month: $start->format('Y-m'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'from' => $this->from,
            'to' => $this->to,
            'facility_id' => $this->facilityId,
            'area_id' => $this->areaId,
            'format' => $this->format,
            'month' => $this->month,
        ], fn ($value) => $value !== null && $value !== '');
    }
}
