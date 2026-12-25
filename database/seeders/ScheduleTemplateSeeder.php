<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\ScheduleAnchor;
use App\Enums\ScheduleAppliesTo;
use App\Enums\ScheduleCondition;
use App\Enums\ScheduleEventType;
use App\Models\ScheduleTemplate;
use App\Models\ScheduleTemplateItem;
use App\Models\Vaccine;
use Illuminate\Database\Seeder;

class ScheduleTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $pregnancy = $this->template(
            ScheduleAppliesTo::Pregnancy,
            'Antenatal care, 8 contacts (WHO 2016)',
            'WHO, New guidelines on antenatal care for a positive pregnancy experience (7 Nov 2016)',
        );

        $anc = [
            [1, 'ANC contact 1', 84, 84, 14],
            [2, 'ANC contact 2', 140, 7, 7],
            [3, 'ANC contact 3', 182, 7, 7],
            [4, 'ANC contact 4', 210, 7, 7],
            [5, 'ANC contact 5', 238, 7, 6],
            [6, 'ANC contact 6', 252, 6, 6],
            [7, 'ANC contact 7', 266, 6, 6],
            [8, 'ANC contact 8', 280, 6, 7],
        ];

        foreach ($anc as [$seq, $label, $offset, $before, $after]) {
            $this->item($pregnancy, $seq, $label, ScheduleEventType::AncContact, ScheduleAnchor::Lmp, $offset, 0, $before, $after);
        }

        $this->item($pregnancy, 9, 'Expected delivery', ScheduleEventType::DeliveryDue, ScheduleAnchor::Edd, 0, 0, 0, 0);

        $pnc = $this->template(
            ScheduleAppliesTo::PostnatalMother,
            'Postnatal care (WHO 2022)',
            'WHO recommendations on maternal and newborn care for a positive postnatal experience (30 Mar 2022)',
        );

        $this->item($pnc, 1, 'Postnatal check 1 (first 24 hours)', ScheduleEventType::PncContact, ScheduleAnchor::DeliveryDate, 0, 0, 0, 1);
        $this->item($pnc, 2, 'Postnatal check 2 (48 to 72 hours)', ScheduleEventType::PncContact, ScheduleAnchor::DeliveryDate, 2, 0, 0, 1);
        $this->item($pnc, 3, 'Postnatal check 3 (days 7 to 14)', ScheduleEventType::PncContact, ScheduleAnchor::DeliveryDate, 7, 0, 0, 7);
        $this->item($pnc, 4, 'Postnatal check 4 (week 6)', ScheduleEventType::PncContact, ScheduleAnchor::DeliveryDate, 35, 0, 0, 6);

        $baby = $this->template(
            ScheduleAppliesTo::Baby,
            'Newborn checks and routine immunisation (South Sudan)',
            'WHO 2022 postnatal contacts; South Sudan EPI Coverage Survey 2017; MoH/WHO/UNICEF MCV2 release 14 Aug 2025',
        );

        $this->item($baby, 1, 'Newborn check 1 (first 24 hours)', ScheduleEventType::BabyCheckup, ScheduleAnchor::BirthDate, 0, 0, 0, 1);
        $this->item($baby, 2, 'Newborn check 2 (48 to 72 hours)', ScheduleEventType::BabyCheckup, ScheduleAnchor::BirthDate, 2, 0, 0, 1);
        $this->item($baby, 3, 'Newborn check 3 (days 7 to 14)', ScheduleEventType::BabyCheckup, ScheduleAnchor::BirthDate, 7, 0, 0, 7);
        $this->item($baby, 4, 'Newborn check 4 (week 6)', ScheduleEventType::BabyCheckup, ScheduleAnchor::BirthDate, 35, 0, 0, 6);

        $bcg = Vaccine::query()->where('code', 'bcg')->value('id');
        $opv = Vaccine::query()->where('code', 'opv')->value('id');
        $penta = Vaccine::query()->where('code', 'penta')->value('id');
        $ipv = Vaccine::query()->where('code', 'ipv')->value('id');
        $mcv = Vaccine::query()->where('code', 'mcv')->value('id');

        $this->item($baby, 5, 'BCG', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 0, 0, 0, 28, $bcg, 1);
        $this->item($baby, 6, 'OPV 0', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 0, 0, 0, 14, $opv, 0);
        $this->item($baby, 7, 'Penta 1', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 42, 0, 0, 28, $penta, 1);
        $this->item($baby, 8, 'OPV 1', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 42, 0, 0, 28, $opv, 1);
        $this->item($baby, 9, 'Penta 2', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 70, 0, 0, 28, $penta, 2);
        $this->item($baby, 10, 'OPV 2', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 70, 0, 0, 28, $opv, 2);
        $this->item($baby, 11, 'Penta 3', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 98, 0, 0, 28, $penta, 3);
        $this->item($baby, 12, 'OPV 3', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 98, 0, 0, 28, $opv, 3);
        $this->item($baby, 13, 'IPV 1', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 98, 0, 0, 28, $ipv, 1);
        $this->item($baby, 14, 'Measles (MCV) 1', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 0, 9, 0, 30, $mcv, 1);
        $this->item($baby, 15, 'Measles (MCV) 2', ScheduleEventType::VaccineDose, ScheduleAnchor::BirthDate, 0, 18, 0, 30, $mcv, 2);
    }

    private function template(ScheduleAppliesTo $appliesTo, string $name, string $source): ScheduleTemplate
    {
        return ScheduleTemplate::query()->updateOrCreate(
            ['applies_to' => $appliesTo, 'version' => 1],
            [
                'name' => $name,
                'status' => ContentStatus::Draft,
                'source_reference' => $source,
            ],
        );
    }

    private function item(
        ScheduleTemplate $template,
        int $sequence,
        string $label,
        ScheduleEventType $event,
        ScheduleAnchor $anchor,
        int $offsetDays,
        int $offsetMonths,
        int $before,
        int $after,
        ?int $vaccineId = null,
        ?int $dose = null,
    ): void {
        ScheduleTemplateItem::query()->updateOrCreate(
            ['schedule_template_id' => $template->id, 'sequence' => $sequence],
            [
                'label' => $label,
                'event_type' => $event,
                'anchor' => $anchor,
                'offset_days' => $offsetDays,
                'offset_months' => $offsetMonths,
                'window_before_days' => $before,
                'window_after_days' => $after,
                'vaccine_id' => $vaccineId,
                'dose_number' => $dose,
                'condition' => ScheduleCondition::Always,
                'send_reminder' => true,
                'is_active' => true,
            ],
        );
    }
}
