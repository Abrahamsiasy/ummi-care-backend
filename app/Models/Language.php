<?php

namespace App\Models;

use App\Enums\SmsEncoding;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\TracksAuthor;
use Database\Factories\LanguageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    /** @use HasFactory<LanguageFactory> */
    use Auditable, HasFactory, TracksAuthor;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sms_encoding' => SmsEncoding::class,
            'is_rtl' => 'boolean',
            'ui_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
