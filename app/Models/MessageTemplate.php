<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\MessageTemplateKey;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\TracksAuthor;
use Database\Factories\MessageTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageTemplate extends Model
{
    /** @use HasFactory<MessageTemplateFactory> */
    use Auditable, HasFactory, TracksAuthor;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'key' => MessageTemplateKey::class,
            'status' => ContentStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'language_code', 'code');
    }
}
