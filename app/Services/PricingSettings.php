<?php

namespace App\Services;

class PricingSettings
{
    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return [
            'pricing.currency',
            'pricing.per_clinic_month',
            'pricing.per_mother_month',
            'pricing.setup_fee',
            'pricing.sms_per_message',
        ];
    }

    /**
     * @return array{currency: string, per_clinic_month: string, per_mother_month: string, setup_fee: string, sms_per_message: string}
     */
    public static function all(): array
    {
        return [
            'currency' => self::string('pricing.currency'),
            'per_clinic_month' => self::string('pricing.per_clinic_month'),
            'per_mother_month' => self::string('pricing.per_mother_month'),
            'setup_fee' => self::string('pricing.setup_fee'),
            'sms_per_message' => self::string('pricing.sms_per_message'),
        ];
    }

    public static function amount(string $key): ?string
    {
        $value = self::string($key);

        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    public static function display(?string $amount): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        $currency = self::string('pricing.currency');
        $formatted = number_format((float) $amount, 2, '.', ',');

        return $currency !== '' ? $currency.' '.$formatted : $formatted;
    }

    public static function hasPublicPrice(): bool
    {
        return self::amount('pricing.per_clinic_month') !== null
            || self::amount('pricing.per_mother_month') !== null
            || self::amount('pricing.setup_fee') !== null;
    }

    private static function string(string $key): string
    {
        $value = Settings::get($key, '');

        return is_string($value) || is_numeric($value) ? trim((string) $value) : '';
    }
}
