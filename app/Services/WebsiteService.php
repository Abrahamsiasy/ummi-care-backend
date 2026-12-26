<?php

namespace App\Services;

use App\Models\WebsiteJob;
use App\Models\WebsiteMember;
use App\Models\WebsitePost;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebsiteService
{
    /**
     * @return array{
     *     contact_email: string,
     *     contact_phone: string,
     *     address: string,
     *     city: string,
     *     country: string,
     *     organisation: string,
     *     terms: string,
     *     privacy: string,
     *     seo_title: string,
     *     seo_description: string,
     *     show_members_on_home: bool,
     *     show_members_in_nav: bool,
     *     location_line: string
     * }
     */
    public function publicDetails(): array
    {
        $details = [
            'contact_email' => trim((string) Settings::get('website.contact_email', '')),
            'contact_phone' => trim((string) Settings::get('website.contact_phone', '')),
            'address' => trim((string) Settings::get('website.address', '')),
            'city' => trim((string) Settings::get('website.city', '')),
            'country' => trim((string) Settings::get('website.country', 'South Sudan')),
            'organisation' => trim((string) Settings::get('website.organisation', '')),
            'terms' => trim((string) Settings::get('website.terms', '')),
            'privacy' => trim((string) Settings::get('website.privacy', '')),
            'seo_title' => trim((string) Settings::get('website.seo_title', '')),
            'seo_description' => trim((string) Settings::get('website.seo_description', '')),
            'show_members_on_home' => (bool) Settings::get('website.show_members_on_home', true),
            'show_members_in_nav' => (bool) Settings::get('website.show_members_in_nav', false),
        ];

        $details['location_line'] = collect([$details['address'], $details['city'], $details['country']])
            ->filter()
            ->implode(', ');

        return $details;
    }

    public function termsText(): string
    {
        $custom = trim((string) Settings::get('website.terms', ''));

        return $custom !== '' ? $custom : __('landing.terms_default');
    }

    public function privacyText(): string
    {
        $custom = trim((string) Settings::get('website.privacy', ''));

        return $custom !== '' ? $custom : __('landing.privacy_default');
    }

    public function showMembersOnHome(): bool
    {
        return (bool) Settings::get('website.show_members_on_home', true);
    }

    public function showMembersInNav(): bool
    {
        return (bool) Settings::get('website.show_members_in_nav', false);
    }

    /**
     * @return Collection<int, WebsiteMember>
     */
    public function publishedMembers()
    {
        return WebsiteMember::query()->published()->get();
    }

    /**
     * @return Collection<int, WebsitePost>
     */
    public function publishedPosts(?string $type = null, ?int $limit = null)
    {
        $query = WebsitePost::query()->published();

        if (is_string($type) && $type !== '') {
            $query->where('type', $type);
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function publishedPost(string $slug, ?string $type = null): WebsitePost
    {
        $query = WebsitePost::query()->published()->where('slug', $slug);

        if (is_string($type) && $type !== '') {
            $query->where('type', $type);
        }

        return $query->firstOrFail();
    }

    /**
     * @return Collection<int, WebsiteJob>
     */
    public function publishedJobs(?int $limit = null)
    {
        $query = WebsiteJob::query()->published();

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function publishedJob(string $slug): WebsiteJob
    {
        return WebsiteJob::query()->published()->where('slug', $slug)->firstOrFail();
    }

    public function uniqueSlug(string $title, string $table, ?int $ignoreId = null, ?string $requested = null): string
    {
        $base = Str::slug($requested ?: $title) ?: 'item';
        $slug = $base;
        $i = 2;

        while (
            DB::table($table)
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    public function storePhoto(UploadedFile $file, ?string $oldPath = null): string
    {
        return $this->storeImage($file, 'website/members', $oldPath);
    }

    public function storeCover(UploadedFile $file, ?string $oldPath = null): string
    {
        return $this->storeImage($file, 'website/posts', $oldPath);
    }

    public function deletePhoto(?string $path): void
    {
        if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function storeImage(UploadedFile $file, string $directory, ?string $oldPath = null): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $path = $directory.'/'.uniqid('file-', true).'.'.$extension;
        Storage::disk('public')->put($path, file_get_contents($file->getRealPath()) ?: '');

        $this->deletePhoto($oldPath);

        return $path;
    }
}
