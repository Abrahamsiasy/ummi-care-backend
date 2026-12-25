<?php

namespace App\Http\Requests;

use App\Models\StaffDocumentType;
use Illuminate\Foundation\Http\FormRequest;

class StoreStaffDocumentRequest extends FormRequest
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
        $type = StaffDocumentType::query()->find($this->input('staff_document_type_id'));

        return [
            'staff_document_type_id' => ['required', 'exists:staff_document_types,id'],
            'document_number' => [$type?->requires_number ? 'required' : 'nullable', 'string', 'max:100'],
            'issuing_body' => [$type?->requires_issuer ? 'required' : 'nullable', 'string', 'max:150'],
            'issuing_country' => ['nullable', 'string', 'size:2'],
            'issue_date' => [$type?->requires_issue_date ? 'required' : 'nullable', 'date', 'before_or_equal:today'],
            'expiry_date' => [$type?->requires_expiry_date ? 'required' : 'nullable', 'date', 'after:issue_date'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
