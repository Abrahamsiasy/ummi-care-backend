<?php

namespace App\Models;

use App\Enums\AreaLevel;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\TracksAuthor;
use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Area extends Model
{
    /** @use HasFactory<AreaFactory> */
    use Auditable, HasFactory, SoftDeletes, TracksAuthor;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'level' => AreaLevel::class,
            'is_active' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::clearDescendantCache());
        static::deleted(fn () => self::clearDescendantCache());
        static::restored(fn () => self::clearDescendantCache());
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class);
    }

    /**
     * @return list<int>
     */
    public function descendantIds(): array
    {
        return Cache::remember('area.descendants.'.$this->id, 3600, function (): array {
            $ids = [$this->id];
            $frontier = [$this->id];

            while ($frontier !== []) {
                $children = self::query()->whereIn('parent_id', $frontier)->pluck('id')->all();
                $frontier = $children;
                $ids = array_merge($ids, $children);
            }

            return array_values(array_unique($ids));
        });
    }

    public static function clearDescendantCache(): void
    {
        foreach (self::query()->withTrashed()->pluck('id') as $id) {
            Cache::forget('area.descendants.'.$id);
        }
    }
}
