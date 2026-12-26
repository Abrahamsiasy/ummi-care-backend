<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

class MailSettingsService
{
    public function apply(): void
    {
        $mailer = (string) Settings::get('mail.mailer', 'env');

        if ($mailer === '' || $mailer === 'env') {
            return;
        }

        $fromAddress = trim((string) Settings::get('mail.from_address', ''));
        $fromName = trim((string) Settings::get('mail.from_name', ''));

        if ($fromAddress !== '') {
            config(['mail.from.address' => $fromAddress]);
        }

        if ($fromName !== '') {
            config(['mail.from.name' => $fromName]);
        }

        if ($mailer === 'log') {
            config(['mail.default' => 'log']);
            Mail::purge('log');

            return;
        }

        if ($mailer !== 'smtp') {
            return;
        }

        $encryption = (string) Settings::get('mail.encryption', 'tls');
        $scheme = match ($encryption) {
            'ssl' => 'smtps',
            'tls' => 'smtp',
            default => null,
        };

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.host' => (string) Settings::get('mail.host', ''),
            'mail.mailers.smtp.port' => (int) Settings::get('mail.port', 587),
            'mail.mailers.smtp.username' => $this->nullable(Settings::get('mail.username')),
            'mail.mailers.smtp.password' => $this->password(),
            'mail.mailers.smtp.timeout' => 10,
        ]);

        Mail::purge('smtp');
    }

    public function canSend(): bool
    {
        $this->apply();

        $mailer = (string) config('mail.default');
        $from = trim((string) config('mail.from.address'));

        if ($from === '') {
            return false;
        }

        if (in_array($mailer, ['log', 'array'], true)) {
            return true;
        }

        if ($mailer === 'smtp') {
            return trim((string) config('mail.mailers.smtp.host')) !== '';
        }

        return $mailer !== '';
    }

    public function notifyAddress(): string
    {
        $notify = trim((string) Settings::get('mail.notify_email', ''));

        if ($notify !== '') {
            return $notify;
        }

        return trim((string) Settings::get('website.contact_email', ''));
    }

    public function passwordIsSet(): bool
    {
        return $this->password() !== null;
    }

    public function storePassword(?string $password): void
    {
        if ($password === null || $password === '') {
            return;
        }

        Settings::set('mail.password', Crypt::encryptString($password));
    }

    public function password(): ?string
    {
        $stored = (string) Settings::get('mail.password', '');

        if ($stored === '') {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return $stored;
        }
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
