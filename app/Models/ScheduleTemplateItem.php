<?php

namespace App\Models;

use App\Enums\ScheduleAnchor;
use App\Enums\ScheduleCondition;
use App\Enums\ScheduleEventType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\TracksAuthor;
use Database\Factories\ScheduleTemplateItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleTemplateItem extends Model
{
    /** @use HasFactory<ScheduleTemplateItemFactory> */
    use Auditable, HasFactory, TracksAuthor;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'event_type' => ScheduleEventType::class,
            'anchor' => ScheduleAnchor::class,
            'condition' => ScheduleCondition::class,
            'label_translations' => 'array',
            'send_reminder' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class, 'schedule_template_id');
    }

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class);
    }
}
