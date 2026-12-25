<?php

namespace App\Enums;

enum ScheduleCancelReason: string
{
    case Delivered = 'delivered';
    case PregnancyEnded = 'pregnancy_ended';
    case Recalculated = 'recalculated';
    case NoLongerHighRisk = 'no_longer_high_risk';
    case NowHighRisk = 'now_high_risk';
    case SubjectDied = 'subject_died';
    case TransferredOut = 'transferred_out';
    case LostToFollowUp = 'lost_to_follow_up';
    case TemplateReplaced = 'template_replaced';
    case PastCatchUpAge = 'past_catch_up_age';
    case ConsentWithdrawn = 'consent_withdrawn';
    case Manual = 'manual';
}
