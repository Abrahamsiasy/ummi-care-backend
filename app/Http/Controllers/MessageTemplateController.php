<?php

namespace App\Http\Controllers;

use App\Enums\MessageTemplateKey;
use App\Models\Language;
use App\Models\MessageTemplate;
use App\Services\MessageTemplateService;
use App\Services\SmsLength;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MessageTemplateController extends Controller
{
    public function __construct(private MessageTemplateService $templates) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', MessageTemplate::class);
        $query = MessageTemplate::query()->orderBy('key')->orderByDesc('version');
        if ($search = $request->string('q')->toString()) {
            $query->where('key', 'like', "%{$search}%");
        }

        return view('settings.messages.index', [
            'templates' => $query->paginate(20)->withQueryString(),
            'grid' => $this->templates->translationGrid(),
            'languages' => Language::query()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', MessageTemplate::class);

        return view('settings.messages.form', [
            'template' => new MessageTemplate,
            'languages' => Language::query()->orderBy('name')->get(),
            'measure' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', MessageTemplate::class);
        $this->templates->create($request->validate([
            'key' => ['required', Rule::enum(MessageTemplateKey::class)],
            'language_code' => ['required', 'exists:languages,code'],
            'body' => ['required', 'string'],
        ]));

        return redirect()->route('settings.messages.index')->with('success', __('settings.saved'));
    }

    public function edit(MessageTemplate $messageTemplate): View
    {
        $this->authorize('update', $messageTemplate);
        $language = Language::query()->where('code', $messageTemplate->language_code)->first();

        return view('settings.messages.form', [
            'template' => $messageTemplate,
            'languages' => Language::query()->orderBy('name')->get(),
            'measure' => $language ? SmsLength::measure($messageTemplate->body, $language->sms_encoding) : null,
        ]);
    }

    public function update(Request $request, MessageTemplate $messageTemplate): RedirectResponse
    {
        $this->authorize('update', $messageTemplate);
        $this->templates->update($messageTemplate, $request->validate(['body' => ['required', 'string']]));

        return redirect()->route('settings.messages.index')->with('success', __('settings.saved'));
    }

    public function approve(Request $request, MessageTemplate $messageTemplate): RedirectResponse
    {
        $this->authorize('approve', $messageTemplate);
        $this->templates->approve($messageTemplate, $request->boolean('privacy_confirmed'));

        return back()->with('success', __('settings.approved'));
    }
}
