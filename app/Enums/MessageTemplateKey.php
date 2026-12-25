<?php

namespace App\Enums;

enum MessageTemplateKey: string
{
    case RegistrationWelcome = 'registration_welcome';
    case VisitReminder = 'visit_reminder';
    case VaccineReminder = 'vaccine_reminder';
    case DeliveryDueReminder = 'delivery_due_reminder';
    case MissedVisit = 'missed_visit';
    case BabyWelcome = 'baby_welcome';
    case OptOutConfirmation = 'opt_out_confirmation';
    case RegistrationWelcomeGeneric = 'registration_welcome_generic';
    case VisitReminderGeneric = 'visit_reminder_generic';
    case VaccineReminderGeneric = 'vaccine_reminder_generic';
    case DeliveryDueReminderGeneric = 'delivery_due_reminder_generic';
    case MissedVisitGeneric = 'missed_visit_generic';
    case BabyWelcomeGeneric = 'baby_welcome_generic';
    case OptOutConfirmationGeneric = 'opt_out_confirmation_generic';
}
