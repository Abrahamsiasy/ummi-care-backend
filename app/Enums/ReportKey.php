<?php

namespace App\Enums;

enum ReportKey: string
{
    case FollowUp = 'follow_up';
    case AncCoverage = 'anc_coverage';
    case PostnatalCoverage = 'postnatal_coverage';
    case Deliveries = 'deliveries';
    case Vaccination = 'vaccination';
    case RiskComplications = 'risk_complications';
    case Referrals = 'referrals';
    case MissedVisitReasons = 'missed_visit_reasons';
    case Sms = 'sms';
    case DataQuality = 'data_quality';
    case PartnerMonthly = 'partner_monthly';

    public function isCoverage(): bool
    {
        return in_array($this, [self::AncCoverage, self::PostnatalCoverage], true);
    }
}
