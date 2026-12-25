<?php

namespace App\Models;

use App\Enums\IllnessOutcome;
use App\Enums\Severity;
use App\Enums\TreatedAt;
use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\IllnessFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Illness extends Model
{
    /** @use HasFactory<IllnessFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'onset_date' => 'date',
            'severity' => Severity::class,
            'treated_at' => TreatedAt::class,
            'outcome' => IllnessOutcome::class,
            'resolved_date' => 'date',
        ];
    }

    public function baby(): BelongsTo
    {
        return $this->belongsTo(Baby::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(IllnessType::class, 'illness_type_id');
    }
}
