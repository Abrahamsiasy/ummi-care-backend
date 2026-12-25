<?php

namespace App\Http\Requests;

use App\Enums\EmploymentType;
use App\Enums\RoleName;
use App\Enums\Sex;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $clinical = in_array($this->input('role'), [
            RoleName::Midwife->value,
            RoleName::Supervisor->value,
            RoleName::DataClerk->value,
            RoleName::ClinicalLead->value,
        ], true);

        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::enum(RoleName::class)],
            'temporary_password' => ['nullable', 'string', 'min:10'],
            'invite' => ['sometimes', 'boolean'],
            'cadre_id' => [$clinical ? 'required' : 'nullable', 'exists:staff_cadres,id'],
            'partner_organization_id' => [$this->input('role') === RoleName::PartnerViewer->value ? 'required' : 'nullable', 'exists:partner_organizations,id'],
            'sex' => ['nullable', Rule::enum(Sex::class)],
            'date_of_birth' => ['nullable', 'date'],
            'qualification' => ['nullable', 'string', 'max:150'],
            'years_of_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'employment_type' => ['nullable', Rule::enum(EmploymentType::class)],
            'date_joined' => ['nullable', 'date'],
            'date_left' => ['nullable', 'date', 'after:date_joined'],
            'languages_spoken' => ['nullable', 'array'],
            'address' => ['nullable', 'string', 'max:255'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
            'facility_id' => ['nullable', 'exists:facilities,id'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }
}
