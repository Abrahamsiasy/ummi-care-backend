<?php

namespace App\Rules\Mothers;

use App\Enums\EddMethod;
use App\Enums\PlannedDeliveryPlace;
use Illuminate\Validation\Rule;

class PregnancyRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(string $prefix = 'pregnancy.'): array
    {
        return [
            $prefix.'lmp_date' => ['nullable', 'date', 'before_or_equal:today', 'required_without:'.$prefix.'edd_date'],
            $prefix.'edd_date' => ['nullable', 'date', 'required_without:'.$prefix.'lmp_date'],
            $prefix.'edd_method' => ['nullable', Rule::enum(EddMethod::class)],
            $prefix.'lmp_certain' => ['sometimes', 'boolean'],
            $prefix.'fetuses_count' => ['nullable', 'integer', 'min:1', 'max:5'],
            $prefix.'planned_delivery_place' => ['nullable', Rule::enum(PlannedDeliveryPlace::class)],
            $prefix.'planned_facility_id' => ['nullable', 'exists:facilities,id'],
            $prefix.'already_delivered' => ['sometimes', 'boolean'],
            $prefix.'delivery_date' => ['nullable', 'date'],
            $prefix.'outcome_date' => ['nullable', 'date'],
        ];
    }
}
