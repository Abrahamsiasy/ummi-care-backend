<?php

namespace App\Http\Controllers;

use App\Models\WebsitePost;
use App\Rules\RichTextBody;
use App\Services\HtmlContent;
use App\Services\WebsiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WebsitePostController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', WebsitePost::class);

        return view('settings.posts.index', [
            'posts' => WebsitePost::query()->orderByDesc('published_at')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', WebsitePost::class);

        return view('settings.posts.form', [
            'post' => new WebsitePost(['type' => 'news', 'is_published' => false]),
        ]);
    }

    public function store(Request $request, WebsiteService $website): RedirectResponse
    {
        $this->authorize('create', WebsitePost::class);
        WebsitePost::query()->create($this->payload($request, $website));

        return redirect()->route('settings.posts.index')->with('success', __('settings.saved'));
    }

    public function edit(WebsitePost $post): View
    {
        $this->authorize('update', $post);

        return view('settings.posts.form', ['post' => $post]);
    }

    public function update(Request $request, WebsitePost $post, WebsiteService $website): RedirectResponse
    {
        $this->authorize('update', $post);
        $post->update($this->payload($request, $website, $post));

        return redirect()->route('settings.posts.index')->with('success', __('settings.saved'));
    }

    public function destroy(WebsitePost $post, WebsiteService $website): RedirectResponse
    {
        $this->authorize('delete', $post);
        $website->deletePhoto($post->cover_path);
        $post->delete();

        return redirect()->route('settings.posts.index')->with('success', __('settings.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request, WebsiteService $website, ?WebsitePost $post = null): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['news', 'blog'])],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'body' => ['required', 'string', 'max:50000', new RichTextBody],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'is_published' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'image', 'max:1024', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $published = $request->boolean('is_published');
        $publishedAt = $data['published_at'] ?? $post?->published_at;
        if ($published && $publishedAt === null) {
            $publishedAt = now();
        }

        $payload = [
            'type' => $data['type'],
            'title' => $data['title'],
            'slug' => $website->uniqueSlug($data['title'], 'website_posts', $post?->id, $data['slug'] ?? null),
            'excerpt' => $data['excerpt'] ?? null,
            'body' => app(HtmlContent::class)->sanitize($data['body']),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'is_published' => $published,
            'published_at' => $published ? $publishedAt : ($data['published_at'] ?? $post?->published_at),
        ];

        if ($request->hasFile('cover')) {
            $payload['cover_path'] = $website->storeCover($request->file('cover'), $post?->cover_path);
        }

        return $payload;
    }
}
