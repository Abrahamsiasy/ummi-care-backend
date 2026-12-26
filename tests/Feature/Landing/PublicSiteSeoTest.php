<?php

namespace Tests\Feature\Landing;

use App\Models\WebsiteJob;
use App\Models\WebsiteMember;
use App\Models\WebsitePost;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_seo_files_are_available(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap:', false)
            ->assertSee('GPTBot', false)
            ->assertSee('Disallow: /dashboard', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(route('landing.funding'), false)
            ->assertSee(route('landing.news'), false)
            ->assertSee(route('landing.careers'), false);

        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('pilot has not started', false)
            ->assertSee('692', false);

        $this->get('/feed.xml')
            ->assertOk()
            ->assertSee('<rss', false);
    }

    public function test_funding_page_states_the_issues_and_the_ask(): void
    {
        $this->get(route('landing.funding'))
            ->assertOk()
            ->assertSee(__('landing.funding_title'))
            ->assertSee('692')
            ->assertSee(__('landing.funding_not_text'))
            ->assertSee('February 2027');
    }

    public function test_published_news_and_jobs_are_public_and_drafts_are_hidden(): void
    {
        $news = WebsitePost::factory()->create([
            'title' => 'Pilot planning update',
            'slug' => 'pilot-planning-update',
            'type' => 'news',
        ]);
        WebsitePost::factory()->draft()->create([
            'title' => 'Hidden draft post',
            'slug' => 'hidden-draft-post',
        ]);
        $job = WebsiteJob::factory()->create([
            'title' => 'Field coordinator',
            'slug' => 'field-coordinator',
        ]);
        WebsiteJob::factory()->draft()->create([
            'title' => 'Hidden draft role',
            'slug' => 'hidden-draft-role',
        ]);

        $this->get(route('landing.news'))
            ->assertOk()
            ->assertSee('Pilot planning update')
            ->assertDontSee('Hidden draft post');

        $this->get(route('landing.news.show', $news->slug))
            ->assertOk()
            ->assertSee('Pilot planning update')
            ->assertSee('NewsArticle', false);

        $this->get(route('landing.careers'))
            ->assertOk()
            ->assertSee('Field coordinator')
            ->assertDontSee('Hidden draft role');

        $this->get(route('landing.careers.show', $job->slug))
            ->assertOk()
            ->assertSee('JobPosting', false);
    }

    public function test_member_visibility_settings_control_home_and_navigation(): void
    {
        WebsiteMember::factory()->create([
            'name' => 'Company Member',
            'role' => 'Director',
            'is_published' => true,
        ]);

        Settings::set('website.show_members_on_home', false);
        Settings::set('website.show_members_in_nav', false);

        $this->get(route('landing'))
            ->assertOk()
            ->assertDontSee('Company Member')
            ->assertDontSee(route('landing.team'), false);

        Settings::set('website.show_members_on_home', true);
        Settings::set('website.show_members_in_nav', true);

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Company Member')
            ->assertSee(route('landing.team'), false);

        $this->get(route('landing.team'))
            ->assertOk()
            ->assertSee('Company Member');
    }
}
