<?php

namespace App\Services\Mothers;

use App\Models\Facility;
use App\Models\Mother;
use App\Models\NumberSequence;
use App\Services\Settings;
use Illuminate\Support\Facades\DB;

class MotherNumberGenerator
{
    public function assign(Mother $mother): string
    {
        if ($mother->mother_number) {
            return $mother->mother_number;
        }

        $facility = $mother->facility ?? Facility::query()->findOrFail($mother->facility_id);
        $yy = $mother->registration_date->format('y');
        $key = 'mother:'.$facility->code.':'.$yy;

        $number = DB::transaction(function () use ($key, $facility, $yy) {
            $row = NumberSequence::query()->lockForUpdate()->find($key);

            if (! $row) {
                NumberSequence::query()->create([
                    'key' => $key,
                    'next_value' => 1,
                ]);
                $row = NumberSequence::query()->lockForUpdate()->find($key);
            }

            $seq = $row->next_value;
            $row->update(['next_value' => $seq + 1]);

            $format = Settings::get('mothers.id_format', '{FACILITY_CODE}-{YY}-{SEQ5}');

            return strtr($format, [
                '{FACILITY_CODE}' => $facility->code,
                '{YY}' => $yy,
                '{SEQ5}' => str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
            ]);
        });

        $mother->update(['mother_number' => $number]);

        return $number;
    }
}
