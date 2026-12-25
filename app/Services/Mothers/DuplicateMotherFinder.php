<?php

namespace App\Services\Mothers;

use App\Models\Mother;
use App\Models\User;
use App\Support\BlindIndex;
use App\Support\Phone;
use Illuminate\Support\Collection;

class DuplicateMotherFinder
{
    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, array<string, mixed>>
     */
    public function find(array $data, ?User $viewer = null): Collection
    {
        $phone = Phone::normalise($data['phone'] ?? null);
        $hash = BlindIndex::hash($phone);
        $first = trim((string) ($data['first_name'] ?? ''));
        $last = trim((string) ($data['last_name'] ?? ''));
        $year = $this->birthYear($data);

        if (! $hash && ($first === '' || $last === '' || ! $year)) {
            return collect();
        }

        $query = Mother::query()->with(['facility', 'area']);

        $query->where(function ($q) use ($hash, $first, $last, $year, $data): void {
            if ($hash) {
                $q->orWhere('phone_hash', $hash);
            }

            if ($first !== '' && $last !== '' && $year) {
                $q->orWhere(function ($name) use ($first, $last, $year, $data): void {
                    $name->whereRaw('lower(first_name) = ?', [mb_strtolower($first)])
                        ->whereRaw('lower(last_name) = ?', [mb_strtolower($last)])
                        ->where(function ($dob) use ($year): void {
                            $dob->whereYear('date_of_birth', '>=', $year - 2)
                                ->whereYear('date_of_birth', '<=', $year + 2);
                        })
                        ->where(function ($place) use ($data): void {
                            if (! empty($data['area_id'])) {
                                $place->orWhere('area_id', $data['area_id']);
                            }
                            if (! empty($data['facility_id'])) {
                                $place->orWhere('facility_id', $data['facility_id']);
                            }
                        });
                });
            }
        });

        return $query->get()->map(function (Mother $mother) use ($viewer) {
            $visible = $viewer && $mother->isVisibleTo($viewer);

            if ($visible) {
                return [
                    'id' => $mother->id,
                    'visible' => true,
                    'name' => $mother->displayName(),
                    'mother_number' => $mother->mother_number,
                    'clinic' => $mother->facility?->name,
                ];
            }

            return [
                'id' => $mother->id,
                'visible' => false,
                'initials' => $mother->initials(),
                'birth_year' => $mother->date_of_birth?->year,
                'area' => $mother->area?->name,
                'clinic' => $mother->facility?->name,
                'note' => __('mothers.ask_supervisor'),
            ];
        })->values();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function birthYear(array $data): ?int
    {
        if (! empty($data['date_of_birth'])) {
            return (int) substr((string) $data['date_of_birth'], 0, 4);
        }

        if (! empty($data['age_years_at_registration'])) {
            return (int) now()->year - (int) $data['age_years_at_registration'];
        }

        return null;
    }
}
