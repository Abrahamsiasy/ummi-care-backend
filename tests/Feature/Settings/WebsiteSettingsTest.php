<?php

namespace Tests\Feature\Settings;

use App\Enums\RoleName;
use App\Models\WebsiteMember;
use App\Models\WebsitePost;
use App\Services\Settings;

class WebsiteSettingsTest extends SettingsTestCase
{
    public function test_admin_can_save_website_location_and_terms(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('settings.website.update'), [
                'organisation' => 'Ummi Care team',
                'contact_email' => 'hello@example.org',
                'contact_phone' => '0912000000',
                'address' => 'Office to be confirmed',
                'city' => 'Juba',
                'country' => 'South Sudan',
                'terms' => 'Custom terms for the public website.',
                'privacy' => 'Custom privacy notice.',
                'show_members_on_home' => '1',
                'show_members_in_nav' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('hello@example.org', Settings::get('website.contact_email'));
        $this->assertSame('Juba', Settings::get('website.city'));
        $this->assertSame('Custom terms for the public website.', Settings::get('website.terms'));

        $this->post(route('logout'));

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('hello@example.org')
            ->assertSee('Juba');

        $this->get(route('landing.terms'))
            ->assertOk()
            ->assertSee('Custom terms for the public website.');
    }

    public function test_admin_can_publish_a_website_member(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('settings.members.store'), [
                'name' => 'Amina Deng',
                'role' => 'Midwife',
                'bio' => 'Works with mothers in the pilot area.',
                'sort_order' => 1,
                'is_published' => '1',
            ])
            ->assertRedirect(route('settings.members.index'));

        $this->assertDatabaseHas('website_members', [
            'name' => 'Amina Deng',
            'role' => 'Midwife',
            'is_published' => 1,
        ]);

        $this->post(route('logout'));

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Amina Deng')
            ->assertSee('Midwife');
    }

    public function test_unpublished_member_is_hidden_from_the_landing_page(): void
    {
        WebsiteMember::factory()->create([
            'name' => 'Hidden Member',
            'is_published' => false,
        ]);

        $this->get(route('landing'))
            ->assertOk()
            ->assertDontSee('Hidden Member');
    }

    public function test_midwife_cannot_manage_website_settings_or_members(): void
    {
        $midwife = $this->userWithRole(RoleName::Midwife);

        $this->actingAs($midwife)
            ->get(route('settings.website.edit'))
            ->assertForbidden();

        $this->actingAs($midwife)
            ->get(route('settings.members.index'))
            ->assertForbidden();
    }

    public function test_admin_can_publish_news_and_a_job(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('settings.posts.store'), [
                'type' => 'news',
                'title' => 'Clinic workshop planned',
                'body' => 'The team plans a workshop before the pilot starts.',
                'is_published' => '1',
            ])
            ->assertRedirect(route('settings.posts.index'));

        $this->actingAs($admin)
            ->post(route('settings.jobs.store'), [
                'title' => 'Data clerk',
                'description' => 'Support clinic records during the pilot.',
                'location' => 'South Sudan',
                'is_published' => '1',
            ])
            ->assertRedirect(route('settings.jobs.index'));

        $this->post(route('logout'));

        $this->get(route('landing.news'))
            ->assertOk()
            ->assertSee('Clinic workshop planned');

        $this->get(route('landing.careers'))
            ->assertOk()
            ->assertSee('Data clerk');
    }

    public function test_admin_can_publish_a_rich_text_blog_post(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('settings.posts.create'))
            ->assertOk()
            ->assertSee('data-richtext', false);

        $this->actingAs($admin)
            ->post(route('settings.posts.store'), [
                'type' => 'blog',
                'title' => 'Clinic notes',
                'body' => '<p>The team plans a <strong>workshop</strong>.</p><script>alert(1)</script>',
                'is_published' => '1',
            ])
            ->assertRedirect(route('settings.posts.index'));

        $post = WebsitePost::query()->where('slug', 'clinic-notes')->first();
        $this->assertNotNull($post);
        $this->assertStringContainsString('<strong>workshop</strong>', $post->body);
        $this->assertStringNotContainsString('<script>', $post->body);

        $this->post(route('logout'));

        $this->get(route('landing.blog.show', $post->slug))
            ->assertOk()
            ->assertSee('<strong>workshop</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_empty_rich_text_body_is_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from(route('settings.posts.create'))
            ->post(route('settings.posts.store'), [
                'type' => 'news',
                'title' => 'Empty body',
                'body' => '<p><br></p>',
            ])
            ->assertRedirect(route('settings.posts.create'))
            ->assertSessionHasErrors('body');
    }
}
