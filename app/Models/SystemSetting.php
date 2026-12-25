<?php

namespace App\Models;

use App\Enums\SettingType;
use App\Models\Concerns\Auditable;
use Database\Factories\SystemSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    /** @use HasFactory<SystemSettingFactory> */
    use Auditable, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'value' => 'json',
            'type' => SettingType::class,
        ];
    }
}
