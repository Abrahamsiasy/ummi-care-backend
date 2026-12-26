<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\WebsiteJobFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebsiteJob extends Model
{
    /** @use HasFactory<WebsiteJobFactory> */
    use Auditable, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('closes_at')->orWhere('closes_at', '>=', now());
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function seoTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function seoDescription(): string
    {
        return $this->seo_description ?: str($this->description)->limit(160)->toString();
    }
}
