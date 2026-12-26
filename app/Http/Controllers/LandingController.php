<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactMessageRequest;
use App\Models\WebsiteJob;
use App\Models\WebsitePost;
use App\Services\ContactInboxService;
use App\Services\ContactMessageService;
use App\Services\PricingSettings;
use App\Services\Settings;
use App\Services\WebsiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(WebsiteService $website): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('landing.index', [
            'branding' => Settings::branding(),
            'members' => $website->showMembersOnHome() ? $website->publishedMembers() : collect(),
            'showMembersOnHome' => $website->showMembersOnHome(),
            'posts' => $website->publishedPosts(limit: 3),
            'pricing' => PricingSettings::all(),
        ]);
    }

    public function funding(): View
    {
        return view('landing.funding', [
            'branding' => Settings::branding(),
        ]);
    }

    public function team(WebsiteService $website): View
    {
        return view('landing.team', [
            'branding' => Settings::branding(),
            'members' => $website->publishedMembers(),
        ]);
    }

    public function news(WebsiteService $website): View
    {
        return view('landing.posts.index', [
            'branding' => Settings::branding(),
            'type' => 'news',
            'posts' => $website->publishedPosts('news'),
        ]);
    }

    public function blog(WebsiteService $website): View
    {
        return view('landing.posts.index', [
            'branding' => Settings::branding(),
            'type' => 'blog',
            'posts' => $website->publishedPosts('blog'),
        ]);
    }

    public function newsShow(string $slug, WebsiteService $website): View
    {
        $post = $website->publishedPost($slug, 'news');

        return view('landing.posts.show', [
            'branding' => Settings::branding(),
            'post' => $post,
        ]);
    }

    public function blogShow(string $slug, WebsiteService $website): View
    {
        $post = $website->publishedPost($slug, 'blog');

        return view('landing.posts.show', [
            'branding' => Settings::branding(),
            'post' => $post,
        ]);
    }

    public function careers(WebsiteService $website): View
    {
        return view('landing.careers.index', [
            'branding' => Settings::branding(),
            'jobs' => $website->publishedJobs(),
        ]);
    }

    public function careerShow(string $slug, WebsiteService $website): View
    {
        return view('landing.careers.show', [
            'branding' => Settings::branding(),
            'job' => $website->publishedJob($slug),
        ]);
    }

    public function terms(WebsiteService $website): View
    {
        return view('landing.legal', [
            'branding' => Settings::branding(),
            'title' => __('landing.terms_title'),
            'lead' => __('landing.terms_lead'),
            'body' => $website->termsText(),
        ]);
    }

    public function privacy(WebsiteService $website): View
    {
        return view('landing.legal', [
            'branding' => Settings::branding(),
            'title' => __('landing.privacy_page_title'),
            'lead' => __('landing.privacy_page_lead'),
            'body' => $website->privacyText(),
        ]);
    }

    public function credits(): View
    {
        return view('landing.credits', [
            'branding' => Settings::branding(),
            'credits' => $this->imageCredits(),
        ]);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /dashboard',
            'Disallow: /login',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /password',
            'Disallow: /staff',
            'Disallow: /mothers',
            'Disallow: /babies',
            'Disallow: /visits',
            'Disallow: /referrals',
            'Disallow: /followups',
            'Disallow: /schedules',
            'Disallow: /messages',
            'Disallow: /reports',
            'Disallow: /settings',
            'Disallow: /audit',
            'Disallow: /contact-messages',
            'Disallow: /profile',
            'Disallow: /sync-conflicts',
            'Disallow: /devices',
            'Disallow: /api',
            '',
            'User-agent: GPTBot',
            'Allow: /',
            '',
            'User-agent: ChatGPT-User',
            'Allow: /',
            '',
            'User-agent: Google-Extended',
            'Allow: /',
            '',
            'User-agent: Googlebot',
            'Allow: /',
            '',
            'User-agent: ClaudeBot',
            'Allow: /',
            '',
            'User-agent: anthropic-ai',
            'Allow: /',
            '',
            'User-agent: PerplexityBot',
            'Allow: /',
            '',
            'User-agent: Applebot-Extended',
            'Allow: /',
            '',
            'Sitemap: '.route('landing.sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(WebsiteService $website): Response
    {
        $urls = [
            ['loc' => route('landing'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => route('landing.funding'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => route('landing.news'), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('landing.blog'), 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => route('landing.careers'), 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => route('landing.team'), 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => route('landing.terms'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => route('landing.privacy'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => route('landing.credits'), 'changefreq' => 'yearly', 'priority' => '0.2'],
        ];

        foreach (WebsitePost::query()->published()->get() as $post) {
            $urls[] = [
                'loc' => $post->type === 'blog' ? route('landing.blog.show', $post->slug) : route('landing.news.show', $post->slug),
                'lastmod' => optional($post->updated_at)->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ];
        }

        foreach (WebsiteJob::query()->published()->get() as $job) {
            $urls[] = [
                'loc' => route('landing.careers.show', $job->slug),
                'lastmod' => optional($job->updated_at)->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.5',
            ];
        }

        return response()
            ->view('landing.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }

    public function feed(WebsiteService $website): Response
    {
        return response()
            ->view('landing.feed', [
                'posts' => $website->publishedPosts(limit: 30),
                'branding' => Settings::branding(),
            ])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function llms(WebsiteService $website): Response
    {
        $details = $website->publicDetails();
        $appName = Settings::branding()['app_name'] ?: 'Ummi Care';

        $lines = [
            '# '.$appName,
            '',
            '> '.__('landing.llms_summary'),
            '',
            __('landing.llms_status'),
            '',
            '## '.__('landing.problem_title'),
            __('landing.problem_lead'),
            __('landing.problem_distance'),
            '',
            '- '.__('landing.stat_mmr_value').' '.__('landing.stat_mmr_label').' ('.__('landing.stat_mmr_source').')',
            '- '.__('landing.stat_neonatal_value').' '.__('landing.stat_neonatal_label').' ('.__('landing.stat_neonatal_source').')',
            '- '.__('landing.stat_anc_value').' '.__('landing.stat_anc_label'),
            '- '.__('landing.stat_anc4_value').' '.__('landing.stat_anc4_label'),
            '- '.__('landing.stat_facility_value').' '.__('landing.stat_facility_label'),
            '- '.__('landing.stat_pnc_value').' '.__('landing.stat_pnc_label'),
            '',
            '## '.__('landing.llms_pages'),
            '- ['.__('landing.page_title').']('.route('landing').')',
            '- ['.__('landing.funding_title').']('.route('landing.funding').')',
            '- ['.__('landing.news_title').']('.route('landing.news').')',
            '- ['.__('landing.blog_title').']('.route('landing.blog').')',
            '- ['.__('landing.careers_title').']('.route('landing.careers').')',
            '- ['.__('landing.team_title').']('.route('landing.team').')',
            '- ['.__('landing.terms_title').']('.route('landing.terms').')',
            '- ['.__('landing.privacy_page_title').']('.route('landing.privacy').')',
            '',
            '## '.__('landing.llms_funding'),
            __('landing.funding_lead'),
            __('landing.pilot_3_text'),
            '',
            '## Contact',
            $details['contact_email'] !== '' ? $details['contact_email'] : __('landing.footer_contact'),
            $details['location_line'] !== '' ? $details['location_line'] : __('landing.footer_location_pending'),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function storeContact(StoreContactMessageRequest $request, ContactMessageService $messages, ContactInboxService $inbox): RedirectResponse
    {
        if ($request->filled('website')) {
            return redirect()
                ->to(route('landing').'#partner')
                ->with('success', __('landing.contact_thanks'));
        }

        $message = $messages->store($request->safe()->only(['name', 'organisation', 'organisation_type', 'interested_in', 'email', 'message']), $request->ip());
        $inbox->notifyAdmin($message);

        return redirect()
            ->to(route('landing').'#partner')
            ->with('success', __('landing.contact_thanks'));
    }

    /**
     * @return list<array{file: string, photographer: string, source: string, licence: string, licence_url: string}>
     */
    public function imageCredits(): array
    {
        return [
            [
                'file' => 'hero-mother-baby.webp',
                'photographer' => 'Carmen Soler',
                'source' => 'https://www.pexels.com/photo/joyful-mursi-tribe-mother-and-child-in-ethiopia-28535157/',
                'licence' => 'Pexels License',
                'licence_url' => 'https://www.pexels.com/license/',
            ],
            [
                'file' => 'problem-rural-clinic.webp',
                'photographer' => 'Denis Ngai',
                'source' => 'https://www.pexels.com/photo/black-elderly-people-sitting-on-chairs-in-yard-of-hospital-in-poor-african-village-4483669/',
                'licence' => 'Pexels License',
                'licence_url' => 'https://www.pexels.com/license/',
            ],
            [
                'file' => 'story-midwife-visit.webp',
                'photographer' => 'mk_photoz',
                'source' => 'https://www.pexels.com/photo/healthcare-outreach-in-kaduna-nigeria-33132346/',
                'licence' => 'Pexels License',
                'licence_url' => 'https://www.pexels.com/license/',
            ],
            [
                'file' => 'story-phone-sms.webp',
                'photographer' => 'August de Richelieu',
                'source' => 'https://www.pexels.com/photo/woman-with-a-headwrap-looking-at-her-cell-phone-7433210/',
                'licence' => 'Pexels License',
                'licence_url' => 'https://www.pexels.com/license/',
            ],
            [
                'file' => 'story-follow-up.webp',
                'photographer' => 'Lagos Food Bank Initiative',
                'source' => 'https://www.pexels.com/photo/women-on-checkup-in-doctors-office-8248433/',
                'licence' => 'Pexels License',
                'licence_url' => 'https://www.pexels.com/license/',
            ],
            [
                'file' => 'features-mother-baby.webp',
                'photographer' => 'PNW Production',
                'source' => 'https://www.pexels.com/photo/mother-and-child-smiling-at-the-camera-7328140/',
                'licence' => 'Pexels License',
                'licence_url' => 'https://www.pexels.com/license/',
            ],
            [
                'file' => 'timeline-newborn.webp',
                'photographer' => 'Speak Media Uganda',
                'source' => 'https://www.pexels.com/photo/nurse-caring-for-infant-in-hospital-nursery-34185235/',
                'licence' => 'Pexels License',
                'licence_url' => 'https://www.pexels.com/license/',
            ],
            [
                'file' => 'privacy-mother-baby.webp',
                'photographer' => 'Ab Pixels',
                'source' => 'https://www.pexels.com/photo/african-mother-holding-baby-in-traditional-attire-33890119/',
                'licence' => 'Pexels License',
                'licence_url' => 'https://www.pexels.com/license/',
            ],
            [
                'file' => 'partner-community.webp',
                'photographer' => 'Mahmut Yılmaz',
                'source' => 'https://www.pexels.com/photo/mother-and-child-in-ethiopian-market-39539369/',
                'licence' => 'Pexels License',
                'licence_url' => 'https://www.pexels.com/license/',
            ],
        ];
    }
}
