<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\BillingPlan;
use App\Enums\FacilityStatus;
use App\Enums\MotherStatus;
use App\Enums\SmsStatus;
use App\Models\Facility;
use App\Models\Mother;
use App\Models\Organisation;
use App\Models\SmsMessage;
use Carbon\CarbonImmutable;

class UsageReportService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return array{
     *     organisation: Organisation,
     *     month: string,
     *     billing_plan: string,
     *     active_clinics: int,
     *     active_mothers: int,
     *     sms_sent: int,
     *     subscription_amount: string|null,
     *     sms_amount: string|null,
     *     setup_amount: string|null,
     *     estimated_amount: string|null,
     *     currency: string,
     *     prices_missing: bool
     * }
     */
    public function build(Organisation $organisation, string $month): array
    {
        $timezone = (string) config('app.display_timezone', 'Africa/Juba');
        $start = CarbonImmutable::createFromFormat('Y-m', $month, $timezone)->startOfMonth()->utc();
        $end = CarbonImmutable::createFromFormat('Y-m', $month, $timezone)->endOfMonth()->utc();

        $clinicIds = Facility::query()
            ->where('organisation_id', $organisation->id)
            ->where('status', FacilityStatus::Active)
            ->pluck('id');

        $activeClinics = $clinicIds->count();
        $activeMothers = $clinicIds->isEmpty()
            ? 0
            : Mother::query()
                ->whereIn('facility_id', $clinicIds)
                ->where('status', MotherStatus::Active)
                ->count();

        $motherIds = $clinicIds->isEmpty()
            ? collect()
            : Mother::query()->whereIn('facility_id', $clinicIds)->pluck('id');

        $smsSent = $motherIds->isEmpty()
            ? 0
            : SmsMessage::query()
                ->whereIn('mother_id', $motherIds)
                ->whereIn('status', [SmsStatus::Sent, SmsStatus::Delivered])
                ->where(function ($query) use ($start, $end): void {
                    $query->whereBetween('sent_at', [$start, $end])
                        ->orWhere(function ($inner) use ($start, $end): void {
                            $inner->whereNull('sent_at')->whereBetween('created_at', [$start, $end]);
                        });
                })
                ->count();

        $planPriceKey = $organisation->billing_plan === BillingPlan::PerMother
            ? 'pricing.per_mother_month'
            : 'pricing.per_clinic_month';
        $planPrice = PricingSettings::amount($planPriceKey);
        $smsPrice = PricingSettings::amount('pricing.sms_per_message');
        $setupPrice = PricingSettings::amount('pricing.setup_fee');
        $setupDue = $organisation->contract_start !== null
            && $organisation->contract_start->timezone($timezone)->format('Y-m') === $month;

        $subscription = $planPrice === null
            ? null
            : number_format(
                (float) $planPrice * ($organisation->billing_plan === BillingPlan::PerMother ? $activeMothers : $activeClinics),
                2,
                '.',
                '',
            );
        $smsAmount = $smsPrice === null ? null : number_format((float) $smsPrice * $smsSent, 2, '.', '');
        $setupAmount = ! $setupDue ? '0.00' : $setupPrice;

        $neededMissing = $planPrice === null
            || ($smsSent > 0 && $smsPrice === null)
            || ($setupDue && $setupPrice === null);

        $estimated = null;
        if (! $neededMissing) {
            $estimated = number_format(
                (float) $subscription + (float) ($smsAmount ?? '0.00') + (float) ($setupAmount ?? '0.00'),
                2,
                '.',
                '',
            );
        }

        return [
            'organisation' => $organisation,
            'month' => $month,
            'billing_plan' => $organisation->billing_plan->value,
            'active_clinics' => $activeClinics,
            'active_mothers' => $activeMothers,
            'sms_sent' => $smsSent,
            'subscription_amount' => $subscription,
            'sms_amount' => $smsAmount,
            'setup_amount' => $setupDue ? $setupAmount : '0.00',
            'estimated_amount' => $estimated,
            'currency' => PricingSettings::all()['currency'],
            'prices_missing' => $neededMissing,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return list<string>
     */
    public function headers(): array
    {
        return [
            'organisation',
            'month',
            'billing_plan',
            'active_clinics',
            'active_mothers',
            'sms_sent',
            'subscription_amount',
            'sms_amount',
            'setup_amount',
            'estimated_amount',
            'currency',
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<string, string|int>
     */
    public function exportRow(array $report): array
    {
        return [
            'organisation' => $report['organisation']->name,
            'month' => $report['month'],
            'billing_plan' => $report['billing_plan'],
            'active_clinics' => $report['active_clinics'],
            'active_mothers' => $report['active_mothers'],
            'sms_sent' => $report['sms_sent'],
            'subscription_amount' => $report['subscription_amount'] ?? '',
            'sms_amount' => $report['sms_amount'] ?? '',
            'setup_amount' => $report['setup_amount'] ?? '',
            'estimated_amount' => $report['estimated_amount'] ?? '',
            'currency' => $report['currency'],
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function csv(array $report): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $this->headers());
        fputcsv($handle, array_values($this->exportRow($report)));
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        $this->auditExport($report, 'csv');

        return $csv;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function auditExport(array $report, string $format): void
    {
        $this->audit->write(AuditAction::Exported, $report['organisation'], null, [
            'report' => 'usage',
            'format' => $format,
            'month' => $report['month'],
            'active_clinics' => $report['active_clinics'],
            'active_mothers' => $report['active_mothers'],
            'sms_sent' => $report['sms_sent'],
        ]);
    }
}
