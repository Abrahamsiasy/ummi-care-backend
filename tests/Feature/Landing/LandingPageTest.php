<?php

namespace Tests\Feature\Landing;

use App\Enums\RoleName;
use App\Models\ContactMessage;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_open_the_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(__('landing.hero_promise'))
            ->assertSee(__('landing.staff_login'))
            ->assertSee(route('login'), false)
            ->assertSee(__('landing.faq_1_q'))
            ->assertSee(__('landing.who_pays_title'))
            ->assertSee(__('landing.plans_title'))
            ->assertSee(__('landing.plans_contact'))
            ->assertSee(__('landing.faq_13_q'))
            ->assertSee(__('landing.footer_credits'))
            ->assertSee(__('landing.terms_title'))
            ->assertSee(route('landing.terms'), false)
            ->assertSee(__('landing.nav_funding'))
            ->assertSee(__('landing.hero_funding'))
            ->assertSee('application/ld+json', false)
            ->assertSee('FAQPage', false);
    }

    public function test_staff_login_link_opens_the_login_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('login-page', false)
            ->assertSee('login-card', false)
            ->assertSee('login-visual', false)
            ->assertSee(__('landing.back_home'))
            ->assertSee(route('landing.terms'), false);
    }

    public function test_terms_and_privacy_pages_are_public(): void
    {
        $this->get(route('landing.terms'))
            ->assertOk()
            ->assertSee(__('landing.terms_title'))
            ->assertSee('The pilot has not started.');

        $this->get(route('landing.privacy'))
            ->assertOk()
            ->assertSee(__('landing.privacy_page_title'))
            ->assertSee('contact form');
    }

    public function test_signed_in_staff_are_sent_from_home_to_the_dashboard(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_contact_form_saves_a_valid_message(): void
    {
        $this->from(route('landing'))
            ->post(route('landing.contact'), [
                'name' => 'Amina Partner',
                'organisation' => 'Sample NGO',
                'organisation_type' => 'ngo',
                'interested_in' => 'pilot',
                'email' => 'amina@example.org',
                'message' => 'We would like to talk about the pilot.',
            ])
            ->assertRedirect(route('landing').'#partner')
            ->assertSessionHas('success', __('landing.contact_thanks'));

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Amina Partner',
            'organisation' => 'Sample NGO',
            'email' => 'amina@example.org',
        ]);
    }

    public function test_contact_form_validates_required_fields(): void
    {
        $this->from(route('landing'))
            ->post(route('landing.contact'), [])
            ->assertRedirect(route('landing'))
            ->assertSessionHasErrors(['name', 'organisation', 'organisation_type', 'interested_in', 'email', 'message']);

        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_contact_form_is_rate_limited(): void
    {
        $payload = [
            'name' => 'Rate Limit',
            'organisation' => 'Sample Clinic',
            'organisation_type' => 'private_clinic',
            'interested_in' => 'subscription',
            'email' => 'clinic@example.org',
            'message' => 'Please contact us.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('landing.contact'), $payload)->assertRedirect();
        }

        $this->post(route('landing.contact'), $payload)->assertStatus(429);
        $this->assertSame(5, ContactMessage::query()->count());
    }

    public function test_honeypot_does_not_save_a_message(): void
    {
        $this->post(route('landing.contact'), [
            'name' => 'Bot',
            'organisation' => 'Spam',
            'organisation_type' => 'other',
            'interested_in' => 'pilot',
            'email' => 'bot@example.org',
            'message' => 'Buy now',
            'website' => 'https://spam.example',
        ])->assertRedirect(route('landing').'#partner');

        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_admin_can_view_contact_messages(): void
    {
        $this->seed(PermissionSeeder::class);
        $admin = User::factory()->role(RoleName::Admin)->create();
        $message = ContactMessage::factory()->create([
            'name' => 'Clinic Lead',
            'email' => 'lead@example.org',
        ]);

        $this->assertNull($message->read_at);

        $this->actingAs($admin)
            ->get(route('contact-messages.index'))
            ->assertOk()
            ->assertSee('Clinic Lead')
            ->assertSee('lead@example.org')
            ->assertViewHas('unreadCount', 1);

        $this->actingAs($admin)
            ->get(route('contact-messages.show', $message))
            ->assertOk()
            ->assertSee($message->message)
            ->assertSee(__('landing.admin_reply'));

        $this->assertNotNull($message->fresh()->read_at);

        $this->actingAs($admin)
            ->get(route('contact-messages.index', ['folder' => 'unread']))
            ->assertOk()
            ->assertDontSee('Clinic Lead')
            ->assertSee(__('landing.admin_empty_unread'))
            ->assertViewHas('unreadCount', 0);

        $this->actingAs($admin)
            ->get(route('contact-messages.compose', $message))
            ->assertOk()
            ->assertSee(__('landing.admin_reply_send'));

        $this->actingAs($admin)
            ->get(route('contact-messages.create'))
            ->assertOk()
            ->assertSee(__('landing.admin_compose_send'));
    }

    public function test_midwife_cannot_view_contact_messages(): void
    {
        $this->seed(PermissionSeeder::class);
        $midwife = User::factory()->role(RoleName::Midwife)->create();

        $this->actingAs($midwife)
            ->get(route('contact-messages.index'))
            ->assertForbidden();
    }
}
