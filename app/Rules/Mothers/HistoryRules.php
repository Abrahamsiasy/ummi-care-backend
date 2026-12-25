<?php

namespace App\Rules\Mothers;

class HistoryRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(string $prefix = ''): array
    {
        $p = $prefix === '' ? '' : $prefix.'.';

        return [
            $p.'previous_pregnancies_count' => ['required', 'integer', 'min:0', 'max:25'],
            $p.'previous_births_count' => ['required', 'integer', 'min:0', 'max:25'],
            $p.'living_children_count' => ['required', 'integer', 'min:0', 'max:30'],
            $p.'miscarriages_count' => ['nullable', 'integer', 'min:0', 'max:25'],
            $p.'stillbirths_count' => ['nullable', 'integer', 'min:0', 'max:25'],
            $p.'neonatal_deaths_count' => ['nullable', 'integer', 'min:0', 'max:25'],
            $p.'caesarean_count' => ['nullable', 'integer', 'min:0', 'max:25'],
            $p.'assisted_deliveries_count' => ['nullable', 'integer', 'min:0', 'max:25'],
            $p.'preterm_births_count' => ['nullable', 'integer', 'min:0', 'max:25'],
            $p.'low_birth_weight_count' => ['nullable', 'integer', 'min:0', 'max:25'],
            $p.'had_heavy_bleeding_after_birth' => ['sometimes', 'boolean'],
            $p.'had_preeclampsia' => ['sometimes', 'boolean'],
            $p.'last_delivery_date' => ['nullable', 'date'],
            $p.'notes' => ['nullable', 'string'],
        ];
    }
}
