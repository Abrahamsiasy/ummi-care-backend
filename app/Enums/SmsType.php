<?php

namespace App\Enums;

enum SmsType: string
{
    case RegistrationWelcome = 'registration_welcome';
    case VisitReminder = 'visit_reminder';
    case VaccineReminder = 'vaccine_reminder';
    case DeliveryDueReminder = 'delivery_due_reminder';
    case MissedVisit = 'missed_visit';
    case WeeklyTip = 'weekly_tip';
    case BabyWelcome = 'baby_welcome';
    case OptOutConfirmation = 'opt_out_confirmation';
    case Manual = 'manual';

    public function countsTowardDailyLimit(): bool
    {
        return ! in_array($this, [self::RegistrationWelcome, self::BabyWelcome], true);
    }

    public function templateKey(bool $generic): ?MessageTemplateKey
    {
        $value = $generic ? $this->value.'_generic' : $this->value;

        return MessageTemplateKey::tryFrom($value);
    }

    public function isBabyMessage(): bool
    {
        return in_array($this, [self::BabyWelcome, self::VaccineReminder], true);
    }
}
