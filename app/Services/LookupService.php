<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\Lookup;
use App\Models\ScheduleTemplateItem;
use App\Models\ServiceType;
use App\Models\Vaccine;
use App\Support\LookupRegistry;
use Illuminate\Support\Facades\Schema;

class LookupService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Lookup $model, array $data): Lookup
    {
        $data['is_draft'] = $model::isClinical();

        return $model::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Lookup $record, array $data): Lookup
    {
        if (array_key_exists('code', $data) && $data['code'] !== $record->code) {
            throw new DomainException(__('settings.lookup_code_locked'));
        }

        unset($data['code']);

        if ($record::isClinical() && isset($data['name']) && $data['name'] !== $record->name && ! $record->is_draft) {
            $data['is_draft'] = true;
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }

        $record->update($data);

        return $record->refresh();
    }

    public function approve(Lookup $record): Lookup
    {
        if (! $record::isClinical()) {
            throw new DomainException(__('settings.lookup_not_clinical'));
        }

        $record->update([
            'is_draft' => false,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return $record->refresh();
    }

    public function approveList(string $slug): void
    {
        $model = LookupRegistry::model($slug);

        if (! $model::isClinical()) {
            throw new DomainException(__('settings.lookup_not_clinical'));
        }

        $model::query()->where('is_draft', true)->each(function (Lookup $record): void {
            $this->approve($record);
        });
    }

    public function delete(Lookup $record): void
    {
        if ($this->isUsed($record)) {
            throw new DomainException(__('settings.lookup_in_use'));
        }

        $record->delete();
    }

    public function hasDraftClinicalLists(): bool
    {
        foreach (LookupRegistry::clinical() as $model) {
            if ($model::query()->where('is_draft', true)->exists()) {
                return true;
            }
        }

        return false;
    }

    private function isUsed(Lookup $record): bool
    {
        if ($record instanceof FacilityType) {
            return Facility::query()->where('facility_type_id', $record->id)->exists();
        }

        if ($record instanceof ServiceType) {
            return $record->getConnection()->table('facility_services')->where('service_type_id', $record->id)->exists();
        }

        if ($record instanceof Vaccine) {
            return ScheduleTemplateItem::query()->where('vaccine_id', $record->id)->exists();
        }

        $map = [
            'condition_types' => ['health_conditions', 'condition_type_id'],
            'complication_types' => ['complications', 'complication_type_id'],
            'medication_catalog' => ['medications', 'medication_id'],
            'allergy_types' => ['allergies', 'allergy_type_id'],
            'danger_signs' => ['visit_danger_signs', 'danger_sign_id'],
            'lab_test_types' => ['lab_results', 'lab_test_type_id'],
            'risk_factors' => ['mother_risk_factors', 'risk_factor_id'],
            'illness_types' => ['illnesses', 'illness_type_id'],
            'referral_reasons' => ['referrals', 'referral_reason_id'],
            'missed_visit_reasons' => ['missed_visits', 'missed_visit_reason_id'],
            'staff_cadres' => ['staff_profiles', 'staff_cadre_id'],
            'staff_document_types' => ['staff_documents', 'staff_document_type_id'],
        ];

        $table = $record->getTable();

        if (! isset($map[$table])) {
            return false;
        }

        [$usedTable, $column] = $map[$table];

        return Schema::hasTable($usedTable)
            && $record->getConnection()->table($usedTable)->where($column, $record->id)->exists();
    }
}
