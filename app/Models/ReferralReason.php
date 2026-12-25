<?php

namespace App\Models;

use App\Enums\ReferralAppliesTo;
use Database\Factories\ReferralReasonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ReferralReason extends Lookup
{
    /** @use HasFactory<ReferralReasonFactory> */
    use HasFactory;

    protected $table = 'referral_reasons';

    public static function isClinical(): bool
    {
        return false;
    }

    protected function extraCasts(): array
    {
        return [
            'applies_to' => ReferralAppliesTo::class,
        ];
    }
}
