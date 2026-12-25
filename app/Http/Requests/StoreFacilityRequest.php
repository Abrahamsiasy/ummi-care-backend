<?php

namespace App\Http\Requests;

use App\Enums\FacilityOwnership;
use App\Enums\FacilityStatus;
use App\Models\Facility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Facility::class) ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('facility')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('facilities', 'code')->ignore($id)],
            'facility_type_id' => ['required', 'exists:facility_types,id'],
            'area_id' => ['required', 'exists:areas,id'],
            'ownership' => ['required', Rule::enum(FacilityOwnership::class)],
            'partner_organization_id' => ['nullable', 'exists:partner_organizations,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'in_charge_name' => ['nullable', 'string', 'max:150'],
            'operating_hours' => ['nullable', 'string', 'max:255'],
            'is_referral_facility' => ['sometimes', 'boolean'],
            'status' => ['nullable', Rule::enum(FacilityStatus::class)],
            'notes' => ['nullable', 'string'],
            'service_type_ids' => ['nullable', 'array'],
            'service_type_ids.*' => ['exists:service_types,id'],
        ];
    }
}
