<?php

namespace App\Rules;

use App\Services\HtmlContent;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RichTextBody implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || app(HtmlContent::class)->isBlank($value)) {
            $fail(__('validation.required', ['attribute' => $attribute]));
        }
    }
}
