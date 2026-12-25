<?php

namespace Database\Seeders;

use App\Enums\AreaLevel;
use App\Enums\FacilityOwnership;
use App\Enums\FacilityStatus;
use App\Models\Area;
use App\Models\Facility;
use App\Models\FacilityType;
use Illuminate\Database\Seeder;
use RuntimeException;

class SampleLocationsSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('SampleLocationsSeeder cannot run in production.');
        }

        $state = Area::query()->updateOrCreate(['code' => 'SMPST'], [
            'name' => 'SAMPLE - State',
            'level' => AreaLevel::State,
            'parent_id' => null,
            'is_active' => true,
        ]);

        $county = Area::query()->updateOrCreate(['code' => 'SMPCO'], [
            'name' => 'SAMPLE - County',
            'level' => AreaLevel::County,
            'parent_id' => $state->id,
            'is_active' => true,
        ]);

        $payam = Area::query()->updateOrCreate(['code' => 'SMPPA'], [
            'name' => 'SAMPLE - Payam',
            'level' => AreaLevel::Payam,
            'parent_id' => $county->id,
            'is_active' => true,
        ]);

        $typeId = FacilityType::query()->where('code', 'phcu')->value('id')
            ?? FacilityType::query()->value('id');

        $clinics = [
            ['SMPBOA', 'SAMPLE - Boma A', 'SMPA01', 'SAMPLE - Clinic A'],
            ['SMPBOB', 'SAMPLE - Boma B', 'SMPB01', 'SAMPLE - Clinic B'],
            ['SMPBOC', 'SAMPLE - Boma C', 'SMPC01', 'SAMPLE - Clinic C'],
        ];

        foreach ($clinics as [$bomaCode, $bomaName, $clinicCode, $clinicName]) {
            $boma = Area::query()->updateOrCreate(['code' => $bomaCode], [
                'name' => $bomaName,
                'level' => AreaLevel::Boma,
                'parent_id' => $payam->id,
                'is_active' => true,
            ]);

            Facility::query()->updateOrCreate(['code' => $clinicCode], [
                'name' => $clinicName,
                'facility_type_id' => $typeId,
                'area_id' => $boma->id,
                'ownership' => FacilityOwnership::Government,
                'status' => FacilityStatus::Active,
            ]);
        }
    }
}
