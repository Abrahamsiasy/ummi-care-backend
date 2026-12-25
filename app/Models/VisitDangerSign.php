<?php

namespace App\Models;

use App\Models\Concerns\HasClinicalRecord;
use Database\Factories\VisitDangerSignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitDangerSign extends Model
{
    /** @use HasFactory<VisitDangerSignFactory> */
    use HasClinicalRecord, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'present' => 'boolean',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function dangerSign(): BelongsTo
    {
        return $this->belongsTo(DangerSign::class);
    }
}
