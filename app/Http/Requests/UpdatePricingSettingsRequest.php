<?php

namespace App\Http\Requests;

use App\Models\Organisation;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePricingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Organisation::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'currency' => ['nullable', 'string', 'size:3'],
            'per_clinic_month' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'per_mother_month' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'setup_fee' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'sms_per_message' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'currency' => $this->filled('currency') ? strtoupper((string) $this->input('currency')) : null,
            'per_clinic_month' => $this->filled('per_clinic_month') ? $this->input('per_clinic_month') : null,
            'per_mother_month' => $this->filled('per_mother_month') ? $this->input('per_mother_month') : null,
            'setup_fee' => $this->filled('setup_fee') ? $this->input('setup_fee') : null,
            'sms_per_message' => $this->filled('sms_per_message') ? $this->input('sms_per_message') : null,
        ]);
    }
}
