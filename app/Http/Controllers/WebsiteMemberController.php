<?php

namespace App\Http\Controllers;

use App\Models\WebsiteMember;
use App\Services\WebsiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebsiteMemberController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', WebsiteMember::class);

        return view('settings.members.index', [
            'members' => WebsiteMember::query()->orderBy('sort_order')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', WebsiteMember::class);

        return view('settings.members.form', [
            'member' => new WebsiteMember(['is_published' => true, 'sort_order' => 0]),
        ]);
    }

    public function store(Request $request, WebsiteService $website): RedirectResponse
    {
        $this->authorize('create', WebsiteMember::class);
        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $website->storePhoto($request->file('photo'));
        }

        WebsiteMember::query()->create($data);

        return redirect()->route('settings.members.index')->with('success', __('settings.saved'));
    }

    public function edit(WebsiteMember $member): View
    {
        $this->authorize('update', $member);

        return view('settings.members.form', ['member' => $member]);
    }

    public function update(Request $request, WebsiteMember $member, WebsiteService $website): RedirectResponse
    {
        $this->authorize('update', $member);
        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $website->storePhoto($request->file('photo'), $member->photo_path);
        }

        $member->update($data);

        return redirect()->route('settings.members.index')->with('success', __('settings.saved'));
    }

    public function destroy(WebsiteMember $member, WebsiteService $website): RedirectResponse
    {
        $this->authorize('delete', $member);
        $website->deletePhoto($member->photo_path);
        $member->delete();

        return redirect()->route('settings.members.index')->with('success', __('settings.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'role' => ['required', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_published' => ['sometimes', 'boolean'],
            'photo' => ['nullable', 'image', 'max:1024', 'mimes:jpg,jpeg,png,webp'],
        ]);

        unset($data['photo']);
        $data['is_published'] = $request->boolean('is_published');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['bio'] = $data['bio'] ?? null;

        return $data;
    }
}
