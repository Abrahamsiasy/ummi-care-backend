<?php

namespace Tests\Feature\Landing;

use App\Enums\RoleName;
use App\Mail\MailboxComposeMail;
use App\Mail\PartnerMessageReceived;
use App\Mail\PartnerMessageReply;
use App\Models\ContactMessage;
use App\Models\MailboxMessage;
use App\Models\User;
use App\Services\MailSettingsService;
use App\Services\Settings;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(SystemSettingSeeder::class);
    }

    public function test_partner_form_saves_when_mail_is_not_configured(): void
    {
        Mail::fake();

        $this->post(route('landing.contact'), $this->payload())
            ->assertRedirect(route('landing').'#partner');

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'amina@example.org',
            'notify_status' => 'skipped',
        ]);

        Mail::assertNothingSent();
    }

    public function test_partner_form_sends_a_notice_when_mail_is_configured(): void
    {
        Mail::fake();
        Settings::set('mail.notify_email', 'inbox@example.org');
        app(MailSettingsService::class)->apply();

        $this->post(route('landing.contact'), $this->payload())
            ->assertRedirect(route('landing').'#partner');

        $message = ContactMessage::query()->first();
        $this->assertNotNull($message);
        $this->assertSame('sent', $message->notify_status);

        Mail::assertSent(PartnerMessageReceived::class, function (PartnerMessageReceived $mail) use ($message): bool {
            return $mail->hasTo('inbox@example.org')
                && $mail->contactMessage->is($message);
        });
    }

    public function test_partner_form_still_saves_when_sending_fails(): void
    {
        Settings::set('mail.mailer', 'smtp');
        Settings::set('mail.host', '127.0.0.1');
        Settings::set('mail.port', 1);
        Settings::set('mail.from_address', 'noreply@example.org');
        Settings::set('mail.notify_email', 'inbox@example.org');
        app(MailSettingsService::class)->apply();

        $this->post(route('landing.contact'), $this->payload())
            ->assertRedirect(route('landing').'#partner')
            ->assertSessionHas('success', __('landing.contact_thanks'));

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'amina@example.org',
            'notify_status' => 'failed',
        ]);
    }

    public function test_admin_can_reply_when_mail_is_configured(): void
    {
        Mail::fake();
        $admin = User::factory()->role(RoleName::Admin)->create();
        $message = ContactMessage::factory()->create([
            'email' => 'amina@example.org',
            'name' => 'Amina Partner',
        ]);

        $this->actingAs($admin)
            ->post(route('contact-messages.reply', $message), [
                'body' => 'Thank you. We will write back with pilot details.',
            ])
            ->assertRedirect(route('contact-messages.show', $message))
            ->assertSessionHas('success', __('landing.admin_reply_sent'));

        $this->assertDatabaseHas('contact_message_replies', [
            'contact_message_id' => $message->id,
            'status' => 'sent',
        ]);

        Mail::assertSent(PartnerMessageReply::class, function (PartnerMessageReply $mail): bool {
            return $mail->hasTo('amina@example.org');
        });
    }

    public function test_admin_reply_is_blocked_when_mail_is_not_configured(): void
    {
        Mail::fake();
        Settings::set('mail.mailer', 'smtp');
        Settings::set('mail.host', '');
        Settings::set('mail.from_address', 'noreply@example.org');
        app(MailSettingsService::class)->apply();

        $admin = User::factory()->role(RoleName::Admin)->create();
        $message = ContactMessage::factory()->create();

        $this->actingAs($admin)
            ->from(route('contact-messages.compose', $message))
            ->post(route('contact-messages.reply', $message), [
                'body' => 'We cannot send this yet.',
            ])
            ->assertRedirect(route('contact-messages.compose', $message))
            ->assertSessionHasErrors('body');

        $this->assertSame(0, $message->replies()->count());
        Mail::assertNothingSent();
    }

    public function test_admin_can_save_smtp_settings_without_showing_the_password(): void
    {
        $admin = User::factory()->role(RoleName::Admin)->create();

        $this->actingAs($admin)
            ->put(route('settings.mail.update'), [
                'mailer' => 'smtp',
                'host' => 'smtp.example.org',
                'port' => 587,
                'username' => 'mailer',
                'password' => 'secret-pass',
                'encryption' => 'tls',
                'from_address' => 'noreply@example.org',
                'from_name' => 'Ummi Care',
                'notify_email' => 'inbox@example.org',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('smtp.example.org', Settings::get('mail.host'));
        $this->assertNotSame('secret-pass', Settings::get('mail.password'));
        $this->assertSame('secret-pass', app(MailSettingsService::class)->password());

        $this->actingAs($admin)
            ->get(route('settings.mail.edit'))
            ->assertOk()
            ->assertDontSee('secret-pass')
            ->assertSee('smtp.example.org');
    }

    public function test_admin_can_compose_and_send_when_mail_is_configured(): void
    {
        Mail::fake();
        $admin = User::factory()->role(RoleName::Admin)->create();

        $this->actingAs($admin)
            ->post(route('contact-messages.send'), [
                'to_email' => 'partner@example.org',
                'to_name' => 'Clinic Lead',
                'subject' => 'Pilot follow-up',
                'body' => 'Thank you for writing. We will follow up shortly.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('landing.admin_compose_sent'));

        $this->assertDatabaseHas('mailbox_messages', [
            'to_email' => 'partner@example.org',
            'subject' => 'Pilot follow-up',
            'status' => 'sent',
        ]);

        Mail::assertSent(MailboxComposeMail::class, function (MailboxComposeMail $mail): bool {
            return $mail->hasTo('partner@example.org')
                && $mail->mailboxMessage->subject === 'Pilot follow-up';
        });

        $this->actingAs($admin)
            ->get(route('contact-messages.index', ['folder' => 'sent']))
            ->assertOk()
            ->assertSee('Pilot follow-up')
            ->assertSee('partner@example.org');
    }

    public function test_admin_compose_and_reply_store_rich_text(): void
    {
        Mail::fake();
        $admin = User::factory()->role(RoleName::Admin)->create();
        $message = ContactMessage::factory()->create([
            'email' => 'amina@example.org',
            'name' => 'Amina Partner',
        ]);

        $this->actingAs($admin)
            ->get(route('contact-messages.create'))
            ->assertOk()
            ->assertSee('data-richtext', false);

        $this->actingAs($admin)
            ->post(route('contact-messages.send'), [
                'to_email' => 'partner@example.org',
                'subject' => 'Pilot follow-up',
                'body' => '<p>Thank you for <strong>writing</strong>.</p><script>alert(1)</script>',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', __('landing.admin_compose_sent'));

        $sent = MailboxMessage::query()->first();
        $this->assertNotNull($sent);
        $this->assertStringContainsString('<strong>writing</strong>', $sent->body);
        $this->assertStringNotContainsString('<script>', $sent->body);

        $this->actingAs($admin)
            ->get(route('contact-messages.sent.show', $sent))
            ->assertOk()
            ->assertSee('<strong>writing</strong>', false);

        $this->actingAs($admin)
            ->get(route('contact-messages.compose', $message))
            ->assertOk()
            ->assertSee('data-richtext', false);

        $this->actingAs($admin)
            ->post(route('contact-messages.reply', $message), [
                'body' => '<p>We will write back with <em>pilot details</em>.</p>',
            ])
            ->assertRedirect(route('contact-messages.show', $message));

        $this->assertDatabaseHas('contact_message_replies', [
            'contact_message_id' => $message->id,
            'status' => 'sent',
        ]);
        $this->assertStringContainsString('<em>pilot details</em>', $message->replies()->first()?->body ?? '');
    }

    public function test_admin_compose_is_blocked_when_mail_is_not_configured(): void
    {
        Mail::fake();
        Settings::set('mail.mailer', 'smtp');
        Settings::set('mail.host', '');
        Settings::set('mail.from_address', 'noreply@example.org');
        app(MailSettingsService::class)->apply();

        $admin = User::factory()->role(RoleName::Admin)->create();

        $this->actingAs($admin)
            ->from(route('contact-messages.create'))
            ->post(route('contact-messages.send'), [
                'to_email' => 'partner@example.org',
                'subject' => 'Pilot follow-up',
                'body' => 'This should not send yet.',
            ])
            ->assertRedirect(route('contact-messages.create'))
            ->assertSessionHasErrors('body');

        $this->assertSame(0, MailboxMessage::query()->count());
        Mail::assertNothingSent();
    }

    public function test_midwife_cannot_open_mail_settings_or_reply(): void
    {
        $midwife = User::factory()->role(RoleName::Midwife)->create();
        $message = ContactMessage::factory()->create();

        $this->actingAs($midwife)
            ->get(route('settings.mail.edit'))
            ->assertForbidden();

        $this->actingAs($midwife)
            ->post(route('contact-messages.reply', $message), ['body' => 'No'])
            ->assertForbidden();

        $this->actingAs($midwife)
            ->get(route('contact-messages.create'))
            ->assertForbidden();
    }

    /**
     * @return array{name: string, organisation: string, email: string, message: string}
     */
    private function payload(): array
    {
        return [
            'name' => 'Amina Partner',
            'organisation' => 'Sample NGO',
            'organisation_type' => 'ngo',
            'interested_in' => 'pilot',
            'email' => 'amina@example.org',
            'message' => 'We would like to talk about the pilot.',
        ];
    }
}
