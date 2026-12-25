<?php

namespace Database\Seeders;

use App\Enums\ConsentType;
use App\Enums\ContentStatus;
use App\Models\ConsentText;
use Illuminate\Database\Seeder;

class ConsentTextSeeder extends Seeder
{
    public function run(): void
    {
        $texts = [
            ConsentType::DataStorage->value => 'Draft. We ask to store your health information and your baby\'s health information so your midwives can follow your care. Your midwives, their supervisors at your clinic, and the medical lead can see it. Partner organisations only see totals, without names. We keep the record until you ask us to stop, then it is anonymised. Saying no does not stop you getting care at the clinic. You can change your mind at any time by telling your midwife.',
            ConsentType::Sms->value => 'Draft. We ask to send SMS messages to your phone about visits and care. The messages do not include health details. Your midwives and their supervisors arrange these messages. Partner organisations do not receive your messages. We keep a record of consent until you ask us to stop. Saying no does not stop you getting care at the clinic. You can change your mind at any time by telling your midwife.',
            ConsentType::DataSharing->value => 'Draft. We ask to share identifiable information with named partner organisations only if you agree. Your midwives, their supervisors at your clinic, and the medical lead already see your record for care. Other partners only see totals without names unless you agree to more. We keep the record until you ask us to stop, then it is anonymised. Saying no does not stop you getting care at the clinic. You can change your mind at any time by telling your midwife.',
            ConsentType::Photo->value => 'Draft. We ask to store a photo of you so clinic staff can recognise your record. Your midwives, their supervisors at your clinic, and the medical lead can see it. Partner organisations only see totals, without names or photos. We keep the photo until you ask us to stop, then the record is anonymised. Saying no does not stop you getting care at the clinic. You can change your mind at any time by telling your midwife.',
        ];

        foreach ($texts as $type => $body) {
            ConsentText::query()->updateOrCreate(
                ['consent_type' => $type, 'language_code' => 'en', 'version' => 1],
                ['body' => $body, 'status' => ContentStatus::Draft],
            );
        }
    }
}
