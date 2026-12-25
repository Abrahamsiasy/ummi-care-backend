<?php

namespace App\Http\Requests;

use App\Rules\Mothers\ConsentRules;
use App\Rules\Mothers\MotherProfileRules;
use App\Rules\Mothers\PregnancyRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreMotherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('mothers.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(
            MotherProfileRules::rules(),
            ConsentRules::rules(),
            PregnancyRules::rules(),
            [
                'primary_midwife_id' => ['nullable', 'exists:users,id'],
                'extra_midwife_ids' => ['nullable', 'array'],
                'extra_midwife_ids.*' => ['exists:users,id'],
                'confirm_not_duplicate' => ['sometimes', 'boolean'],
                'history' => ['nullable', 'array'],
                'conditions' => ['nullable', 'array'],
                'allergies' => ['nullable', 'array'],
                'medications' => ['nullable', 'array'],
            ],
        );
    }
}
