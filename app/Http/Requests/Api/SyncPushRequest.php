<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class SyncPushRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'device_uuid' => ['required', 'uuid'],
            'mutations' => ['required', 'array'],
            'mutations.*.mutation_uuid' => ['required', 'uuid'],
            'mutations.*.entity' => ['required', 'string'],
            'mutations.*.op' => ['required', 'string'],
            'mutations.*.record_uuid' => ['required', 'uuid'],
            'mutations.*.base_version' => ['nullable', 'integer'],
            'mutations.*.client_recorded_at' => ['nullable', 'date'],
            'mutations.*.changed_fields' => ['nullable', 'array'],
            'mutations.*.data' => ['nullable', 'array'],
        ];
    }
}
