<?php

namespace App\Http\Requests;

use App\Rules\Mothers\MotherProfileRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMotherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('mother')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = MotherProfileRules::rules();
        unset($rules['facility_id'], $rules['date_of_birth'], $rules['age_years_at_registration'], $rules['area_id']);
        $rules['area_id'] = ['nullable', 'exists:areas,id'];
        $rules['preferred_language_code'] = ['nullable', 'exists:languages,code'];
        $rules['first_name'] = ['nullable', 'string', 'max:80'];
        $rules['last_name'] = ['nullable', 'string', 'max:80'];

        return $rules;
    }
}
