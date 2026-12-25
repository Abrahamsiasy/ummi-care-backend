<?php

namespace Tests\Feature\Babies;

use App\Enums\RoleName;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\User;
use App\Services\Babies\DeliveryService;
use Tests\Feature\Mothers\MotherTestCase;

abstract class BabyTestCase extends MotherTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function registerTermMother(User $by, Facility $clinic, array $overrides = []): Mother
    {
        $pregnancy = $overrides['pregnancy'] ?? [
            'lmp_date' => now()->subWeeks(40)->toDateString(),
        ];
        unset($overrides['pregnancy']);

        return $this->registerMother($by, $clinic, array_merge($overrides, [
            'pregnancy' => $pregnancy,
        ]));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function deliveryPayload(Mother $mother, array $overrides = []): array
    {
        $base = [
            'pregnancy_id' => $mother->pregnancies()->latest('id')->value('id'),
            'delivery_date' => now()->toDateString(),
            'place_type' => 'home',
            'attendant_type' => 'unknown',
            'delivery_mode' => 'spontaneous_vaginal',
            'babies_born_count' => 1,
            'mother_outcome' => 'well',
            'source' => 'recorded_at_birth',
            'babies' => [
                [
                    'birth_outcome' => 'live_birth',
                    'sex' => 'male',
                    'birth_weight_g' => 3200,
                    'current_feeding_type' => 'unknown',
                ],
            ],
        ];

        if (array_key_exists('babies', $overrides)) {
            $base['babies'] = $overrides['babies'];
            unset($overrides['babies']);
        }

        return array_replace_recursive($base, $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function recordDelivery(User $by, Mother $mother, array $overrides = [])
    {
        return app(DeliveryService::class)->record($this->deliveryPayload($mother, $overrides), $by);
    }

    protected function midwifeAt(Facility $clinic): User
    {
        return $this->makeStaff(RoleName::Midwife, [], $clinic);
    }
}
