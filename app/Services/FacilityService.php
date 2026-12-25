<?php

namespace App\Services;

use App\Enums\FacilityStatus;
use App\Exceptions\DomainException;
use App\Models\Area;
use App\Models\Facility;
use App\Services\Access\ScopeResolver;
use Illuminate\Support\Facades\Schema;

class FacilityService
{
    public function __construct(private AreaService $areas) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>  $serviceIds
     */
    public function create(array $data, array $serviceIds = []): Facility
    {
        $facility = Facility::query()->create($data);
        $facility->services()->sync($serviceIds);
        app(ScopeResolver::class)->forget();

        return $facility->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<int>|null  $serviceIds
     */
    public function update(Facility $facility, array $data, ?array $serviceIds = null): Facility
    {
        if (isset($data['code']) && $data['code'] !== $facility->code && $this->codeIsUsedByMother($facility)) {
            throw new DomainException(__('settings.facility_code_locked'));
        }

        $facility->update($data);
        app(ScopeResolver::class)->forget();

        if ($serviceIds !== null) {
            $facility->services()->sync($serviceIds);
        }

        return $facility->refresh();
    }

    public function setStatus(Facility $facility, FacilityStatus $status): Facility
    {
        $facility->update(['status' => $status]);
        app(ScopeResolver::class)->forget();

        return $facility;
    }

    public function delete(Facility $facility): void
    {
        foreach (['staff_assignments', 'mothers', 'visits', 'referrals'] as $table) {
            if (Schema::hasTable($table) && $facility->getConnection()->table($table)->where('facility_id', $facility->id)->exists()) {
                throw new DomainException(__('settings.facility_in_use'));
            }
        }

        $facility->delete();
        app(ScopeResolver::class)->forget();
    }

    public function areaWarning(?int $areaId): ?string
    {
        if (! $areaId) {
            return null;
        }

        $area = Area::query()->find($areaId);

        if (! $area) {
            return null;
        }

        if ($area->level->value !== $this->areas->lowestEnabledLevel()) {
            return __('settings.facility_area_not_lowest', ['level' => $this->areas->lowestEnabledLevel()]);
        }

        return null;
    }

    public function pickList()
    {
        return Facility::query()->where('status', FacilityStatus::Active)->orderBy('name')->get();
    }

    private function codeIsUsedByMother(Facility $facility): bool
    {
        if (! Schema::hasTable('mothers')) {
            return false;
        }

        return $facility->getConnection()->table('mothers')->where('facility_id', $facility->id)->exists();
    }
}
