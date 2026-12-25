<?php

namespace App\Rules\Mothers;

use App\Enums\ConsentMethod;
use App\Enums\ConsentType;
use Illuminate\Validation\Rule;

class ConsentRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'consents' => ['required', 'array', 'min:1'],
            'consents.*.consent_type' => ['required', Rule::enum(ConsentType::class)],
            'consents.*.granted' => ['required', 'boolean'],
            'consents.*.method' => ['required', Rule::in(array_merge(array_column(ConsentMethod::cases(), 'value'), ['signed']))],
            'consents.*.given_by_name' => ['nullable', 'string', 'max:150'],
            'consents.*.given_by_relationship' => ['nullable', 'string', 'max:50'],
            'consents.*.witnessed_by' => ['nullable', 'exists:users,id'],
            'consents.*.language_code' => ['nullable', 'exists:languages,code'],
        ];
    }
}
