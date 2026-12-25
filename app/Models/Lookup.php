<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\TracksAuthor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class Lookup extends Model
{
    use Auditable, TracksAuthor;

    protected $guarded = [];

    public static function isClinical(): bool
    {
        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function extraCasts(): array
    {
        return [];
    }

    protected function casts(): array
    {
        return array_merge([
            'name_translations' => 'array',
            'is_active' => 'boolean',
            'is_draft' => 'boolean',
            'approved_at' => 'datetime',
        ], $this->extraCasts());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function translatedName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $translations = $this->name_translations ?? [];

        return $translations[$locale] ?? $this->name;
    }
}
