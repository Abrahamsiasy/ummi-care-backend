<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\TipAudience;
use App\Models\WeeklyTip;
use Illuminate\Database\Seeder;

class WeeklyTipSeeder extends Seeder
{
    public function run(): void
    {
        $anc = 'WHO antenatal care guidelines, 7 Nov 2016';
        $pnc = 'WHO postnatal care recommendations, 30 Mar 2022';

        for ($week = 12; $week <= 40; $week++) {
            WeeklyTip::query()->updateOrCreate(
                ['audience' => TipAudience::Pregnancy, 'week_number' => $week, 'language_code' => 'en'],
                [
                    'body' => "Draft. Pregnancy week {$week}: please attend your next antenatal contact. Come to the clinic if you have bleeding, severe headache, fever, or the baby moves less.",
                    'source' => $anc,
                    'status' => ContentStatus::Draft,
                ],
            );
        }

        $babyTips = [
            0 => 'Draft. Keep the baby warm, start breastfeeding, and attend the first check in the first day.',
            1 => 'Draft. Continue breastfeeding and attend the check at 2 to 3 days. Seek care if the baby is not feeding or is too cold.',
            2 => 'Draft. Keep the baby warm and feeding. Watch the cord and come in if it is red or has pus.',
            3 => 'Draft. Breastfeed often. Come to the clinic if the baby has fever, fast breathing, or yellow skin or eyes.',
            4 => 'Draft. Attend the check between days 7 and 14. Keep the baby warm and continue breastfeeding.',
            5 => 'Draft. Vaccines are due around 6 weeks. Please attend the clinic for the baby\'s checks and vaccines.',
            6 => 'Draft. Continue breastfeeding and attend the week 6 check. Keep the baby warm and seek care for danger signs.',
        ];

        foreach ($babyTips as $week => $body) {
            WeeklyTip::query()->updateOrCreate(
                ['audience' => TipAudience::Baby, 'week_number' => $week, 'language_code' => 'en'],
                [
                    'body' => $body,
                    'source' => $pnc,
                    'status' => ContentStatus::Draft,
                ],
            );
        }
    }
}
