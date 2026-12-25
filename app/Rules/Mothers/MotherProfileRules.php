<?php

namespace App\Rules\Mothers;

use App\Enums\BloodGroup;
use App\Enums\EducationLevel;
use App\Enums\MaritalStatus;
use App\Enums\PhoneOwner;
use App\Enums\PhoneType;
use Illuminate\Validation\Rule;

class MotherProfileRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today', 'required_without:age_years_at_registration'],
            'age_years_at_registration' => ['nullable', 'integer', 'min:10', 'max:60', 'required_without:date_of_birth'],
            'phone' => ['nullable', 'string', 'max:20'],
            'phone_type' => ['nullable', Rule::enum(PhoneType::class)],
            'phone_owner' => ['nullable', 'required_with:phone', Rule::enum(PhoneOwner::class)],
            'alternate_contact_name' => ['nullable', 'string', 'max:150'],
            'alternate_contact_relationship' => ['nullable', 'string', 'max:50'],
            'alternate_contact_phone' => ['nullable', 'string', 'max:20'],
            'preferred_language_code' => ['required', 'exists:languages,code'],
            'can_read_sms' => ['sometimes', 'boolean'],
            'area_id' => ['required', 'exists:areas,id'],
            'village' => ['nullable', 'string', 'max:150'],
            'home_directions' => ['nullable', 'string'],
            'marital_status' => ['nullable', Rule::enum(MaritalStatus::class)],
            'education_level' => ['nullable', Rule::enum(EducationLevel::class)],
            'household_size' => ['nullable', 'integer', 'min:1', 'max:50'],
            'blood_group' => ['nullable', Rule::enum(BloodGroup::class)],
            'facility_id' => ['required', 'exists:facilities,id'],
            'registration_date' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
