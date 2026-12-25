<?php

namespace App\Services\Mothers;

use App\Enums\MotherStatus;
use App\Enums\PregnancyStatus;
use App\Enums\UnassignReason;
use App\Exceptions\DomainException;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\MotherTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransferService
{
    public function __construct(
        private MotherAssignmentService $assignments,
        private PregnancyService $pregnancies,
        private LaterModuleHooks $later,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function transfer(Mother $mother, array $data, User $by): MotherTransfer
    {
        if (blank($data['reason'] ?? null)) {
            throw new DomainException(__('mothers.transfer_reason_required'));
        }

        $inside = ! empty($data['to_facility_id']);
        if ($inside) {
            $facility = Facility::query()->findOrFail($data['to_facility_id']);
            if (empty($data['to_midwife_id'])) {
                throw new DomainException(__('mothers.transfer_midwife_required'));
            }
            $toMidwife = User::query()->findOrFail($data['to_midwife_id']);
        } elseif (blank($data['to_outside_name'] ?? null)) {
            throw new DomainException(__('mothers.transfer_outside_name_required'));
        }

        return DB::transaction(function () use ($mother, $data, $by, $inside) {
            $fromMidwifeId = $mother->primary_midwife_id;
            $transfer = MotherTransfer::query()->create([
                'mother_id' => $mother->id,
                'from_facility_id' => $mother->facility_id,
                'to_facility_id' => $data['to_facility_id'] ?? null,
                'to_outside_name' => $data['to_outside_name'] ?? null,
                'from_midwife_id' => $fromMidwifeId,
                'to_midwife_id' => $data['to_midwife_id'] ?? null,
                'reason' => $data['reason'],
                'transferred_by' => $by->id,
                'transferred_at' => now(),
            ]);

            if ($inside) {
                $this->assignments->endAll($mother, $by, UnassignReason::Transferred);
                $mother->update(['facility_id' => $data['to_facility_id']]);
                $this->assignments->assign($mother->fresh(), User::query()->findOrFail($data['to_midwife_id']), $by, true);
            } else {
                $mother->update([
                    'status' => MotherStatus::TransferredOut,
                    'status_changed_at' => now(),
                ]);
                if ($mother->activePregnancy) {
                    $this->pregnancies->changeStatus(
                        $mother->activePregnancy,
                        PregnancyStatus::TransferredOut,
                        null,
                        now()->toDateString(),
                    );
                }
                $this->later->cancelOpenScheduleItems($mother, 'transferred_out');
                $this->later->cancelQueuedSms($mother);
            }

            return $transfer;
        });
    }
}
