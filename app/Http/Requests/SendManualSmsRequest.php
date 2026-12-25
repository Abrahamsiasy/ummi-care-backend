<?php

namespace App\Http\Requests;

use App\Models\Mother;
use Illuminate\Foundation\Http\FormRequest;

class SendManualSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $mother = $this->route('mother');

        return $mother instanceof Mother && $this->user()?->can('sendManual', $mother);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message_template_id' => ['required', 'exists:message_templates,id'],
        ];
    }
}
