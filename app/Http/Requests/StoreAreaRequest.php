<?php

namespace App\Http\Requests;

use App\Enums\AreaLevel;
use App\Models\Area;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Area::class) ?? false;
    }

    public function rules(): array
    {
        $areaId = $this->route('area')?->id;

        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('areas', 'name')->where(fn ($q) => $q->where('parent_id', $this->input('parent_id')))->ignore($areaId),
            ],
            'level' => ['required', Rule::enum(AreaLevel::class)],
            'parent_id' => ['nullable', 'exists:areas,id'],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('areas', 'code')->ignore($areaId)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ];
    }
}
