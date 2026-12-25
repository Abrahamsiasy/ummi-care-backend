<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('visits.record') && $this->user()?->can('health.record');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'uuid' => ['nullable', 'uuid'],
            'visit_type' => ['required', 'string'],
            'mother_id' => ['required', 'exists:mothers,id'],
            'baby_id' => ['nullable', 'exists:babies,id'],
            'pregnancy_id' => ['nullable', 'exists:pregnancies,id'],
            'schedule_item_id' => ['nullable', 'exists:schedule_items,id'],
            'visit_group_uuid' => ['nullable', 'uuid'],
            'visit_date' => ['required', 'date'],
            'visit_time' => ['nullable'],
            'location_type' => ['required', 'string'],
            'facility_id' => ['nullable', 'exists:facilities,id'],
            'performed_by_user_id' => ['nullable', 'exists:users,id'],
            'performed_by_name' => ['nullable', 'string', 'max:150'],
            'advice_given' => ['nullable', 'string'],
            'counselling_topics' => ['nullable', 'array'],
            'next_visit_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'referral_skip_reason' => ['nullable', 'string'],
            'amendment_reason' => ['nullable', 'string', 'max:255'],
            'anc' => ['nullable', 'array'],
            'pnc' => ['nullable', 'array'],
            'baby_checkup' => ['nullable', 'array'],
            'growth' => ['nullable', 'array'],
            'fetal_observations' => ['nullable', 'array'],
            'danger_signs' => ['nullable', 'array'],
            'lab_results' => ['nullable', 'array'],
            'vaccinations' => ['nullable', 'array'],
            'medications' => ['nullable', 'array'],
            'complications' => ['nullable', 'array'],
            'illnesses' => ['nullable', 'array'],
            'referral' => ['nullable', 'array'],
            'mother' => ['nullable', 'array'],
            'babies' => ['nullable', 'array'],
        ];
    }
}
