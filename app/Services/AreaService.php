<?php

namespace App\Services;

use App\Enums\AreaLevel;
use App\Exceptions\DomainException;
use App\Models\Area;
use App\Models\Facility;
use App\Services\Access\ScopeResolver;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AreaService
{
    /**
     * @return list<string>
     */
    public function enabledLevels(): array
    {
        return Settings::get('areas.enabled_levels', ['state', 'county', 'payam', 'boma']);
    }

    public function lowestEnabledLevel(): string
    {
        $levels = $this->enabledLevels();

        return $levels[array_key_last($levels)];
    }

    public function expectedParentLevel(AreaLevel $level): ?AreaLevel
    {
        $enabled = $this->enabledLevels();
        $index = array_search($level->value, $enabled, true);

        if ($index === false) {
            throw ValidationException::withMessages([
                'level' => __('settings.area_level_disabled'),
            ]);
        }

        if ($index === 0) {
            return null;
        }

        return AreaLevel::from($enabled[$index - 1]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Area
    {
        $this->assertHierarchy($data);
        $area = Area::query()->create($data);
        app(ScopeResolver::class)->forget();

        return $area;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Area $area, array $data): Area
    {
        $this->assertHierarchy($data, $area);
        $area->update($data);
        app(ScopeResolver::class)->forget();

        return $area->refresh();
    }

    public function deactivate(Area $area): Area
    {
        $area->update(['is_active' => false]);
        app(ScopeResolver::class)->forget();

        return $area;
    }

    public function delete(Area $area): void
    {
        if ($area->children()->exists()) {
            throw new DomainException(__('settings.area_has_children'));
        }

        if ($area->facilities()->exists()) {
            throw new DomainException(__('settings.area_has_clinics'));
        }

        if (Schema::hasTable('staff_assignments') && $area->getConnection()->table('staff_assignments')->where('area_id', $area->id)->exists()) {
            throw new DomainException(__('settings.area_has_staff'));
        }

        if (Schema::hasTable('mothers') && $area->getConnection()->table('mothers')->where('area_id', $area->id)->exists()) {
            throw new DomainException(__('settings.area_has_mothers'));
        }

        $area->delete();
        app(ScopeResolver::class)->forget();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function assertHierarchy(array $data, ?Area $area = null): void
    {
        $level = $data['level'] instanceof AreaLevel ? $data['level'] : AreaLevel::from($data['level']);
        $expectedParent = $this->expectedParentLevel($level);
        $parentId = $data['parent_id'] ?? null;

        if ($expectedParent === null) {
            if ($parentId) {
                throw ValidationException::withMessages([
                    'parent_id' => __('settings.area_top_level_no_parent'),
                ]);
            }

            return;
        }

        if (! $parentId) {
            throw ValidationException::withMessages([
                'parent_id' => __('settings.area_parent_required', ['level' => $expectedParent->value]),
            ]);
        }

        $parent = Area::query()->find($parentId);

        if (! $parent || $parent->level !== $expectedParent) {
            throw ValidationException::withMessages([
                'parent_id' => __('settings.area_parent_wrong_level', [
                    'child' => $level->value,
                    'parent' => $expectedParent->value,
                ]),
            ]);
        }

        if ($area && (int) $parentId === (int) $area->id) {
            throw ValidationException::withMessages([
                'parent_id' => __('settings.area_cannot_parent_self'),
            ]);
        }
    }

    public function pickList()
    {
        return Area::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function motherCount(Area $area): int
    {
        if (! Schema::hasTable('mothers')) {
            return 0;
        }

        return (int) $area->getConnection()->table('mothers')->whereIn('area_id', $area->descendantIds())->count();
    }

    public function clinicCount(Area $area): int
    {
        return Facility::query()->whereIn('area_id', $area->descendantIds())->count();
    }
}
