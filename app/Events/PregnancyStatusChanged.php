<?php

namespace App\Events;

use App\Enums\PregnancyStatus;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PregnancyStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public int $pregnancyId, public PregnancyStatus $from, public PregnancyStatus $to) {}
}
