<?php

namespace App\Http\Requests;

use App\Enums\BillingPlan;
use App\Enums\OrganisationStatus;
use App\Enums\OrganisationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrganisationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organisation = $this->route('organisation');

        return $organisation !== null && ($this->user()?->can('update', $organisation) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(OrganisationType::class)],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::enum(OrganisationStatus::class)],
            'billing_plan' => ['required', Rule::enum(BillingPlan::class)],
            'contract_start' => ['nullable', 'date'],
            'contract_end' => ['nullable', 'date', 'after_or_equal:contract_start'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
