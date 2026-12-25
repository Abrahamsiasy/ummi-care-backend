<?php

namespace App\Support;

use App\Models\AllergyType;
use App\Models\ComplicationType;
use App\Models\ConditionType;
use App\Models\DangerSign;
use App\Models\FacilityType;
use App\Models\IllnessType;
use App\Models\LabTestType;
use App\Models\Lookup;
use App\Models\MedicationCatalog;
use App\Models\MissedVisitReason;
use App\Models\ReferralReason;
use App\Models\RiskFactor;
use App\Models\ServiceType;
use App\Models\StaffCadre;
use App\Models\StaffDocumentType;
use App\Models\Vaccine;
use InvalidArgumentException;

class LookupRegistry
{
    /**
     * @return array<string, class-string<Lookup>>
     */
    public static function all(): array
    {
        return [
            'facility-types' => FacilityType::class,
            'service-types' => ServiceType::class,
            'condition-types' => ConditionType::class,
            'complication-types' => ComplicationType::class,
            'medication-catalog' => MedicationCatalog::class,
            'allergy-types' => AllergyType::class,
            'vaccines' => Vaccine::class,
            'danger-signs' => DangerSign::class,
            'lab-test-types' => LabTestType::class,
            'risk-factors' => RiskFactor::class,
            'illness-types' => IllnessType::class,
            'referral-reasons' => ReferralReason::class,
            'missed-visit-reasons' => MissedVisitReason::class,
            'staff-cadres' => StaffCadre::class,
            'staff-document-types' => StaffDocumentType::class,
        ];
    }

    /**
     * @return class-string<Lookup>
     */
    public static function model(string $slug): string
    {
        $model = self::all()[$slug] ?? null;

        if ($model === null) {
            throw new InvalidArgumentException("Unknown lookup list [{$slug}].");
        }

        return $model;
    }

    /**
     * @return list<class-string<Lookup>>
     */
    public static function clinical(): array
    {
        return array_values(array_filter(
            self::all(),
            fn (string $model): bool => $model::isClinical(),
        ));
    }

    public static function label(string $slug): string
    {
        return __('settings.lookup_'.$slug);
    }

    /**
     * @return array<string, array{type: string, options?: list<string>}>
     */
    public static function extraFields(string $slug): array
    {
        return match ($slug) {
            'condition-types' => [
                'category' => ['type' => 'select', 'options' => ['chronic', 'infection', 'mental_health', 'disability_injury', 'congenital', 'other']],
                'applies_to' => ['type' => 'select', 'options' => ['mother', 'baby', 'both']],
                'is_sensitive' => ['type' => 'bool'],
            ],
            'complication-types' => [
                'applies_to' => ['type' => 'select', 'options' => ['pregnancy', 'delivery', 'postnatal_mother', 'baby']],
                'default_severity' => ['type' => 'select', 'options' => ['mild', 'moderate', 'severe']],
            ],
            'medication-catalog' => [
                'generic_name' => ['type' => 'string'],
                'form' => ['type' => 'select', 'options' => ['tablet', 'capsule', 'syrup', 'injection', 'drops', 'other']],
                'category' => ['type' => 'select', 'options' => ['supplement', 'antimalarial', 'antiretroviral', 'antibiotic', 'antihypertensive', 'analgesic', 'traditional_herbal', 'other']],
                'default_dose_text' => ['type' => 'string'],
                'is_sensitive' => ['type' => 'bool'],
            ],
            'allergy-types' => [
                'category' => ['type' => 'select', 'options' => ['medicine', 'food', 'environmental', 'other']],
            ],
            'vaccines' => [
                'applies_to' => ['type' => 'select', 'options' => ['mother', 'baby']],
                'total_doses' => ['type' => 'int'],
                'first_dose_number' => ['type' => 'int'],
                'route' => ['type' => 'string'],
                'catch_up_max_age_months' => ['type' => 'int'],
            ],
            'danger-signs' => [
                'applies_to' => ['type' => 'select', 'options' => ['pregnancy', 'postnatal_mother', 'newborn', 'child']],
                'suggests_referral' => ['type' => 'bool'],
                'urgency' => ['type' => 'select', 'options' => ['routine', 'urgent', 'emergency']],
            ],
            'lab-test-types' => [
                'result_type' => ['type' => 'select', 'options' => ['positive_negative', 'numeric', 'select', 'text']],
                'unit' => ['type' => 'string'],
                'is_sensitive' => ['type' => 'bool'],
                'applies_to' => ['type' => 'select', 'options' => ['mother', 'baby', 'both']],
            ],
            'risk-factors' => [
                'rule_key' => ['type' => 'string'],
                'makes_high_risk' => ['type' => 'bool'],
            ],
            'illness-types' => [
                'applies_to' => ['type' => 'select', 'options' => ['baby', 'child']],
                'suggests_referral' => ['type' => 'bool'],
            ],
            'referral-reasons' => [
                'applies_to' => ['type' => 'select', 'options' => ['mother', 'baby', 'both']],
            ],
            'staff-document-types' => [
                'requires_number' => ['type' => 'bool'],
                'requires_issuer' => ['type' => 'bool'],
                'requires_issue_date' => ['type' => 'bool'],
                'requires_expiry_date' => ['type' => 'bool'],
                'is_sensitive_number' => ['type' => 'bool'],
            ],
            default => [],
        };
    }
}
