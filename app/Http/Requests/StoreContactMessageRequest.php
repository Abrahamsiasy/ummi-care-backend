<?php

namespace App\Http\Requests;

use App\Enums\ContactInterest;
use App\Enums\OrganisationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'organisation' => ['required', 'string', 'max:150'],
            'organisation_type' => ['required', Rule::enum(OrganisationType::class)],
            'interested_in' => ['required', Rule::enum(ContactInterest::class)],
            'email' => ['required', 'email', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['nullable', 'string', 'max:150'],
        ];
    }
}
