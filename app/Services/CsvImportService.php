<?php

namespace App\Services;

use App\Enums\AreaLevel;
use App\Enums\FacilityOwnership;
use App\Enums\FacilityStatus;
use App\Models\Area;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\ServiceType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CsvImportService
{
    public function __construct(
        private AreaService $areas,
        private FacilityService $facilities,
    ) {}

    /**
     * @return array{errors: list<array{row: int, column: string, message: string}>, rows: list<array<string, mixed>>}
     */
    public function dryRunAreas(UploadedFile $file): array
    {
        $rows = $this->read($file);
        $errors = [];
        $parsed = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $level = strtolower(trim((string) ($row['level'] ?? '')));
            $name = trim((string) ($row['name'] ?? ''));
            $code = trim((string) ($row['code'] ?? '')) ?: null;

            if ($name === '') {
                $errors[] = ['row' => $line, 'column' => 'name', 'message' => __('settings.csv_required')];
            }

            try {
                $levelEnum = AreaLevel::from($level);
            } catch (\ValueError) {
                $errors[] = ['row' => $line, 'column' => 'level', 'message' => __('settings.csv_invalid_level')];
                $levelEnum = null;
            }

            $parent = $this->resolveParent($row, $parsed);
            if ($levelEnum && $this->areas->expectedParentLevel($levelEnum) !== null) {
                if (! $parent && empty($row['parent_code']) && empty($row['parent_name'])) {
                    $errors[] = ['row' => $line, 'column' => 'parent_code', 'message' => __('settings.csv_parent_required')];
                } elseif (! $parent) {
                    $errors[] = ['row' => $line, 'column' => 'parent_code', 'message' => __('settings.csv_unknown_code')];
                }
            }

            $parsed[] = [
                'level' => $level,
                'name' => $name,
                'code' => $code,
                'parent_code' => trim((string) ($row['parent_code'] ?? '')) ?: null,
                'parent_name' => trim((string) ($row['parent_name'] ?? '')) ?: null,
                'parent_level' => trim((string) ($row['parent_level'] ?? '')) ?: null,
                'latitude' => $row['latitude'] !== '' && $row['latitude'] !== null ? $row['latitude'] : null,
                'longitude' => $row['longitude'] !== '' && $row['longitude'] !== null ? $row['longitude'] : null,
                'parent' => $parent,
            ];
        }

        return ['errors' => $errors, 'rows' => $parsed];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function importAreas(array $rows): int
    {
        return DB::transaction(function () use ($rows): int {
            $count = 0;
            foreach ($rows as $row) {
                $parentId = $this->parentIdFromRow($row);
                $payload = [
                    'level' => $row['level'],
                    'name' => $row['name'],
                    'code' => $row['code'],
                    'parent_id' => $parentId,
                    'latitude' => $row['latitude'],
                    'longitude' => $row['longitude'],
                    'is_active' => true,
                ];

                $existing = $row['code'] ? Area::query()->where('code', $row['code'])->first() : null;
                if ($existing) {
                    $this->areas->update($existing, $payload);
                } else {
                    $this->areas->create($payload);
                }
                $count++;
            }

            return $count;
        });
    }

    /**
     * @return array{errors: list<array{row: int, column: string, message: string}>, rows: list<array<string, mixed>>}
     */
    public function dryRunFacilities(UploadedFile $file): array
    {
        $rows = $this->read($file);
        $errors = [];
        $parsed = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            foreach (['name', 'code', 'facility_type_code', 'area_code', 'ownership'] as $column) {
                if (trim((string) ($row[$column] ?? '')) === '') {
                    $errors[] = ['row' => $line, 'column' => $column, 'message' => __('settings.csv_required')];
                }
            }

            if (! empty($row['facility_type_code']) && ! FacilityType::query()->where('code', $row['facility_type_code'])->exists()) {
                $errors[] = ['row' => $line, 'column' => 'facility_type_code', 'message' => __('settings.csv_unknown_code')];
            }

            if (! empty($row['area_code']) && ! Area::query()->where('code', $row['area_code'])->exists()) {
                $errors[] = ['row' => $line, 'column' => 'area_code', 'message' => __('settings.csv_unknown_code')];
            }

            try {
                if (! empty($row['ownership'])) {
                    FacilityOwnership::from($row['ownership']);
                }
            } catch (\ValueError) {
                $errors[] = ['row' => $line, 'column' => 'ownership', 'message' => __('settings.csv_invalid_ownership')];
            }

            $serviceCodes = array_filter(array_map('trim', explode('|', (string) ($row['services'] ?? ''))));
            foreach ($serviceCodes as $serviceCode) {
                if (! ServiceType::query()->where('code', $serviceCode)->exists()) {
                    $errors[] = ['row' => $line, 'column' => 'services', 'message' => __('settings.csv_unknown_code')];
                }
            }

            $parsed[] = $row + ['service_codes' => $serviceCodes];
        }

        return ['errors' => $errors, 'rows' => $parsed];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function importFacilities(array $rows): int
    {
        return DB::transaction(function () use ($rows): int {
            $count = 0;
            foreach ($rows as $row) {
                $typeId = FacilityType::query()->where('code', $row['facility_type_code'])->value('id');
                $areaId = Area::query()->where('code', $row['area_code'])->value('id');
                $serviceIds = ServiceType::query()->whereIn('code', $row['service_codes'] ?? [])->pluck('id')->all();
                $payload = [
                    'name' => $row['name'],
                    'code' => $row['code'],
                    'facility_type_id' => $typeId,
                    'area_id' => $areaId,
                    'ownership' => $row['ownership'],
                    'phone' => $row['phone'] ?: null,
                    'latitude' => $row['latitude'] !== '' ? $row['latitude'] : null,
                    'longitude' => $row['longitude'] !== '' ? $row['longitude'] : null,
                    'status' => FacilityStatus::Active,
                ];

                $existing = Facility::query()->where('code', $row['code'])->first();
                if ($existing) {
                    $this->facilities->update($existing, $payload, $serviceIds);
                } else {
                    $this->facilities->create($payload, $serviceIds);
                }
                $count++;
            }

            return $count;
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function read(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle) ?: [];
        $header = array_map(fn ($value) => strtolower(trim((string) $value)), $header);
        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            if ($data === [null] || $data === false) {
                continue;
            }
            $row = [];
            foreach ($header as $i => $column) {
                $row[$column] = $data[$i] ?? null;
            }
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<array<string, mixed>>  $pending
     */
    private function resolveParent(array $row, array $pending): ?array
    {
        if (! empty($row['parent_code'])) {
            $existing = Area::query()->where('code', $row['parent_code'])->first();
            if ($existing) {
                return ['id' => $existing->id];
            }
            foreach ($pending as $item) {
                if (($item['code'] ?? null) === $row['parent_code']) {
                    return ['code' => $item['code']];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function parentIdFromRow(array $row): ?int
    {
        if (! empty($row['parent_code'])) {
            return Area::query()->where('code', $row['parent_code'])->value('id');
        }

        if (! empty($row['parent_name']) && ! empty($row['parent_level'])) {
            return Area::query()
                ->where('name', $row['parent_name'])
                ->where('level', $row['parent_level'])
                ->value('id');
        }

        return null;
    }
}
