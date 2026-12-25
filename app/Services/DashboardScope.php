<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Area;
use App\Models\Baby;
use App\Models\Delivery;
use App\Models\Facility;
use App\Models\MissedVisitFollowup;
use App\Models\Mother;
use App\Models\PartnerOrganization;
use App\Models\Pregnancy;
use App\Models\Referral;
use App\Models\ScheduleItem;
use App\Models\SmsMessage;
use App\Models\User;
use App\Models\Visit;
use App\Services\Access\ScopeResolver;
use App\Support\DashboardFilters;
use Illuminate\Database\Eloquent\Builder;

class DashboardScope
{
    public function __construct(private ScopeResolver $scope) {}

    public function isPartner(User $user): bool
    {
        return $user->hasRoleName(RoleName::PartnerViewer);
    }

    public function canSeeIdentifiable(User $user): bool
    {
        return $user->can('reports.view_identifiable') && ! $this->isPartner($user);
    }

    public function canSeeRestrictedCounts(User $user): bool
    {
        if ($this->isPartner($user)) {
            return (bool) Settings::get('reports.partner_sees_restricted_counts', false);
        }

        return $user->can('health.view_sensitive');
    }

    public function canViewHome(User $user): bool
    {
        return $user->exists;
    }

    public function canViewReports(User $user): bool
    {
        return $user->can('reports.view_identifiable') || $user->can('reports.view_aggregate');
    }

    /**
     * @return Builder<Mother>
     */
    public function mothers(User $user, DashboardFilters $filters): Builder
    {
        $query = Mother::query();

        if ($this->isPartner($user)) {
            $this->constrainPartnerMothers($query, $user);
        } else {
            $query->visibleTo($user);
        }

        $this->applyMotherFilters($query, $user, $filters);

        return $query;
    }

    /**
     * @return Builder<ScheduleItem>
     */
    public function scheduleItems(User $user, DashboardFilters $filters): Builder
    {
        return ScheduleItem::query()->whereHas('mother', function (Builder $mother) use ($user, $filters): void {
            $mother->whereIn('id', $this->mothers($user, $filters)->select('mothers.id'));
        });
    }

    /**
     * @return Builder<Delivery>
     */
    public function deliveries(User $user, DashboardFilters $filters): Builder
    {
        return Delivery::query()->whereHas('mother', function (Builder $mother) use ($user, $filters): void {
            $mother->whereIn('id', $this->mothers($user, $filters)->select('mothers.id'));
        });
    }

    /**
     * @return Builder<Baby>
     */
    public function babies(User $user, DashboardFilters $filters): Builder
    {
        return Baby::query()->whereHas('mother', function (Builder $mother) use ($user, $filters): void {
            $mother->whereIn('id', $this->mothers($user, $filters)->select('mothers.id'));
        });
    }

    /**
     * @return Builder<Pregnancy>
     */
    public function pregnancies(User $user, DashboardFilters $filters): Builder
    {
        return Pregnancy::query()->whereHas('mother', function (Builder $mother) use ($user, $filters): void {
            $mother->whereIn('id', $this->mothers($user, $filters)->select('mothers.id'));
        });
    }

    /**
     * @return Builder<Referral>
     */
    public function referrals(User $user, DashboardFilters $filters): Builder
    {
        return Referral::query()->whereHas('mother', function (Builder $mother) use ($user, $filters): void {
            $mother->whereIn('id', $this->mothers($user, $filters)->select('mothers.id'));
        });
    }

    /**
     * @return Builder<MissedVisitFollowup>
     */
    public function followups(User $user, DashboardFilters $filters): Builder
    {
        return MissedVisitFollowup::query()->whereHas('mother', function (Builder $mother) use ($user, $filters): void {
            $mother->whereIn('id', $this->mothers($user, $filters)->select('mothers.id'));
        });
    }

    /**
     * @return Builder<SmsMessage>
     */
    public function sms(User $user, DashboardFilters $filters): Builder
    {
        return SmsMessage::query()->whereHas('mother', function (Builder $mother) use ($user, $filters): void {
            $mother->whereIn('id', $this->mothers($user, $filters)->select('mothers.id'));
        });
    }

    /**
     * @return Builder<Visit>
     */
    public function visits(User $user, DashboardFilters $filters): Builder
    {
        return Visit::query()->whereHas('mother', function (Builder $mother) use ($user, $filters): void {
            $mother->whereIn('id', $this->mothers($user, $filters)->select('mothers.id'));
        });
    }

    /**
     * @return list<int>
     */
    public function partnerFacilityIds(User $user): array
    {
        $areaIds = $this->partnerAreaIds($user);
        if ($areaIds === []) {
            return [];
        }

        return Facility::query()
            ->whereIn('area_id', $areaIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return list<int>
     */
    public function partnerAreaIds(User $user): array
    {
        $partnerId = $user->staffProfile?->partner_organization_id;
        if (! $partnerId) {
            return [];
        }

        $partner = PartnerOrganization::query()->with('areas')->find($partnerId);
        if (! $partner) {
            return [];
        }

        $ids = [];
        foreach ($partner->areas as $area) {
            $ids = array_merge($ids, $area->descendantIds());
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * @return list<Facility>
     */
    public function facilitiesForFilter(User $user): array
    {
        if ($this->isPartner($user)) {
            return Facility::query()->whereIn('id', $this->partnerFacilityIds($user) ?: [0])->orderBy('name')->get()->all();
        }

        $ids = $this->scope->facilityIdsFor($user);
        $query = Facility::query()->orderBy('name');
        if ($ids !== null) {
            $query->whereIn('id', $ids ?: [0]);
        }

        return $query->get()->all();
    }

    /**
     * @return list<Area>
     */
    public function areasForFilter(User $user): array
    {
        if ($this->isPartner($user)) {
            return Area::query()->whereIn('id', $this->partnerAreaIds($user) ?: [0])->orderBy('name')->get()->all();
        }

        $ids = $this->scope->areaIdsFor($user);
        $query = Area::query()->orderBy('name');
        if ($ids !== null) {
            $query->whereIn('id', $ids ?: [0]);
        }

        return $query->get()->all();
    }

    public function scopeHash(User $user, DashboardFilters $filters): string
    {
        $payload = [
            'user' => $user->id,
            'partner' => $this->isPartner($user),
            'type' => $this->isPartner($user) ? 'partner' : $this->scope->motherScopeType($user),
            'facilities' => $this->isPartner($user) ? $this->partnerFacilityIds($user) : $this->scope->facilityIdsFor($user),
            'areas' => $this->isPartner($user) ? $this->partnerAreaIds($user) : $this->scope->areaIdsFor($user),
            'restricted' => $this->canSeeRestrictedCounts($user),
            'filters' => $filters->toArray(),
        ];

        return hash('sha256', json_encode($payload) ?: '');
    }

    /**
     * @param  Builder<Mother>  $query
     */
    private function constrainPartnerMothers(Builder $query, User $user): void
    {
        $facilityIds = $this->partnerFacilityIds($user);
        $areaIds = $this->partnerAreaIds($user);

        $query->where(function (Builder $inner) use ($facilityIds, $areaIds): void {
            $inner->whereIn('facility_id', $facilityIds ?: [0])
                ->orWhereIn('area_id', $areaIds ?: [0]);
        });
    }

    /**
     * @param  Builder<Mother>  $query
     */
    private function applyMotherFilters(Builder $query, User $user, DashboardFilters $filters): void
    {
        if ($filters->facilityId) {
            $allowed = collect($this->facilitiesForFilter($user))->pluck('id')->all();
            if (in_array($filters->facilityId, $allowed, true) || $this->scope->isUnlimited($user)) {
                $query->where('facility_id', $filters->facilityId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($filters->areaId) {
            $area = Area::query()->find($filters->areaId);
            $areaIds = $area?->descendantIds() ?? [0];
            $allowed = collect($this->areasForFilter($user))->pluck('id')->all();
            if ($this->scope->isUnlimited($user) || in_array($filters->areaId, $allowed, true) || $this->isPartner($user)) {
                $query->whereIn('area_id', $areaIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }
    }
}
