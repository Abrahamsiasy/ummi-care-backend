<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\MessageTemplateKey;
use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

class MessageTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $bodies = [
            MessageTemplateKey::RegistrationWelcome->value => 'Draft. Welcome {first_name}. Ummi Care will send visit reminders. Call {project_phone} if you need help.',
            MessageTemplateKey::VisitReminder->value => 'Draft. Hello {first_name}, your {visit_label} is on {visit_date} at {facility_name}.',
            MessageTemplateKey::VaccineReminder->value => 'Draft. Hello {first_name}, {baby_name} has a vaccine visit on {visit_date} at {facility_name}.',
            MessageTemplateKey::DeliveryDueReminder->value => 'Draft. Hello {first_name}, your expected date is {visit_date}. Please contact {midwife_name} on {midwife_phone}.',
            MessageTemplateKey::MissedVisit->value => 'Draft. Hello {first_name}, you missed {visit_label} on {visit_date}. Please contact {facility_name}.',
            MessageTemplateKey::BabyWelcome->value => 'Draft. Welcome {first_name}. We will send reminders for {baby_name}\'s checks.',
            MessageTemplateKey::OptOutConfirmation->value => 'Draft. You will no longer receive Ummi Care messages. You can still get care at the clinic.',
            MessageTemplateKey::RegistrationWelcomeGeneric->value => 'Draft. Welcome. Ummi Care will send visit reminders. Call {project_phone} if you need help.',
            MessageTemplateKey::VisitReminderGeneric->value => 'Draft. You have a visit on {visit_date} at {facility_name}.',
            MessageTemplateKey::VaccineReminderGeneric->value => 'Draft. A vaccine visit is due on {visit_date} at {facility_name}.',
            MessageTemplateKey::DeliveryDueReminderGeneric->value => 'Draft. An expected date is {visit_date}. Please contact your clinic.',
            MessageTemplateKey::MissedVisitGeneric->value => 'Draft. A visit on {visit_date} was missed. Please contact {facility_name}.',
            MessageTemplateKey::BabyWelcomeGeneric->value => 'Draft. We will send reminders for the baby\'s checks.',
            MessageTemplateKey::OptOutConfirmationGeneric->value => 'Draft. This phone will no longer receive Ummi Care messages.',
        ];

        foreach ($bodies as $key => $body) {
            MessageTemplate::query()->updateOrCreate(
                ['key' => $key, 'language_code' => 'en', 'version' => 1],
                ['body' => $body, 'status' => ContentStatus::Draft],
            );
        }
    }
}
