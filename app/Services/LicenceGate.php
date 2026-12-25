<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\User;

class LicenceGate
{
    public function __construct(private StaffDocumentService $documents) {}

    public function assertCanRecordVisit(User $user): void
    {
        if (! Settings::get('staff.block_on_invalid_licence', false)) {
            return;
        }

        if ($this->documents->licenceIsInvalid($user)) {
            throw new DomainException(__('staff.licence_blocks_visits'));
        }
    }

    public function canRecordVisit(User $user): bool
    {
        try {
            $this->assertCanRecordVisit($user);

            return true;
        } catch (DomainException) {
            return false;
        }
    }
}
