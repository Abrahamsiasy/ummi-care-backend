<?php

namespace App\Http\Controllers;

use App\Models\WebsiteJob;
use App\Services\WebsiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebsiteJobController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', WebsiteJob::class);

        return view('settings.jobs.index', [
            'jobs' => WebsiteJob::query()->orderByDesc('published_at')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', WebsiteJob::class);

        return view('settings.jobs.form', [
            'job' => new WebsiteJob(['is_published' => false]),
        ]);
    }

    public function store(Request $request, WebsiteService $website): RedirectResponse
    {
        $this->authorize('create', WebsiteJob::class);
        WebsiteJob::query()->create($this->payload($request, $website));

        return redirect()->route('settings.jobs.index')->with('success', __('settings.saved'));
    }

    public function edit(WebsiteJob $job): View
    {
        $this->authorize('update', $job);

        return view('settings.jobs.form', ['job' => $job]);
    }

    public function update(Request $request, WebsiteJob $job, WebsiteService $website): RedirectResponse
    {
        $this->authorize('update', $job);
        $job->update($this->payload($request, $website, $job));

        return redirect()->route('settings.jobs.index')->with('success', __('settings.saved'));
    }

    public function destroy(WebsiteJob $job): RedirectResponse
    {
        $this->authorize('delete', $job);
        $job->delete();

        return redirect()->route('settings.jobs.index')->with('success', __('settings.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request, WebsiteService $website, ?WebsiteJob $job = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:150'],
            'employment_type' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:50000'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'is_published' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date'],
        ]);

        $published = $request->boolean('is_published');
        $publishedAt = $data['published_at'] ?? $job?->published_at;
        if ($published && $publishedAt === null) {
            $publishedAt = now();
        }

        return [
            'title' => $data['title'],
            'slug' => $website->uniqueSlug($data['title'], 'website_jobs', $job?->id, $data['slug'] ?? null),
            'location' => $data['location'] ?? null,
            'employment_type' => $data['employment_type'] ?? null,
            'description' => $data['description'],
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'is_published' => $published,
            'published_at' => $published ? $publishedAt : ($data['published_at'] ?? $job?->published_at),
            'closes_at' => $data['closes_at'] ?? null,
        ];
    }
}
