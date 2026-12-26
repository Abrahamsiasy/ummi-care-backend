<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\MailSettingsService;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MailSettingController extends Controller
{
    public function edit(MailSettingsService $mail): View
    {
        $this->authorize('update', SystemSetting::class);

        return view('settings.mail.edit', [
            'mail' => [
                'mailer' => Settings::get('mail.mailer', 'env'),
                'host' => Settings::get('mail.host', ''),
                'port' => Settings::get('mail.port', 587),
                'username' => Settings::get('mail.username', ''),
                'encryption' => Settings::get('mail.encryption', 'tls'),
                'from_address' => Settings::get('mail.from_address', ''),
                'from_name' => Settings::get('mail.from_name', ''),
                'notify_email' => Settings::get('mail.notify_email', ''),
                'password_set' => $mail->passwordIsSet(),
                'can_send' => $mail->canSend(),
                'notify_address' => $mail->notifyAddress(),
            ],
        ]);
    }

    public function update(Request $request, MailSettingsService $mail): RedirectResponse
    {
        $this->authorize('update', SystemSetting::class);

        $data = $request->validate([
            'mailer' => ['required', 'in:env,log,smtp'],
            'host' => ['nullable', 'string', 'max:150'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'username' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'max:150'],
            'encryption' => ['required', 'in:none,tls,ssl'],
            'from_address' => ['nullable', 'email', 'max:150'],
            'from_name' => ['nullable', 'string', 'max:150'],
            'notify_email' => ['nullable', 'email', 'max:150'],
        ]);

        Settings::set('mail.mailer', $data['mailer']);
        Settings::set('mail.host', $data['host'] ?? '');
        Settings::set('mail.port', $data['port'] ?? 587);
        Settings::set('mail.username', $data['username'] ?? '');
        Settings::set('mail.encryption', $data['encryption']);
        Settings::set('mail.from_address', $data['from_address'] ?? '');
        Settings::set('mail.from_name', $data['from_name'] ?? '');
        Settings::set('mail.notify_email', $data['notify_email'] ?? '');
        $mail->storePassword($data['password'] ?? null);
        $mail->apply();

        return back()->with('success', __('settings.saved'));
    }
}
