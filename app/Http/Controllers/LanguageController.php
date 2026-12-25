<?php

namespace App\Http\Controllers;

use App\Enums\SmsEncoding;
use App\Models\Language;
use App\Services\LanguageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LanguageController extends Controller
{
    public function __construct(private LanguageService $languages) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Language::class);

        $query = Language::query()->orderBy('name');
        if ($search = $request->string('q')->toString()) {
            $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
        }

        $languages = $query->paginate(20)->withQueryString();
        $missing = [];
        foreach ($languages as $language) {
            $missing[$language->code] = $this->languages->missingApprovedTemplates($language->code);
        }

        return view('settings.languages.index', compact('languages', 'missing'));
    }

    public function create(): View
    {
        $this->authorize('create', Language::class);

        return view('settings.languages.form', ['language' => new Language(['sms_encoding' => SmsEncoding::Gsm7, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Language::class);
        $this->languages->create($this->validated($request));

        return redirect()->route('settings.languages.index')->with('success', __('settings.saved'));
    }

    public function edit(Language $language): View
    {
        $this->authorize('update', $language);

        return view('settings.languages.form', [
            'language' => $language,
            'missing' => $this->languages->missingApprovedTemplates($language->code),
        ]);
    }

    public function update(Request $request, Language $language): RedirectResponse
    {
        $this->authorize('update', $language);
        $this->languages->update($language, $this->validated($request, $language));

        return redirect()->route('settings.languages.index')->with('success', __('settings.saved'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Language $language = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('languages', 'code')->ignore($language?->id)],
            'name' => ['required', 'string', 'max:60'],
            'native_name' => ['nullable', 'string', 'max:60'],
            'sms_encoding' => ['required', Rule::enum(SmsEncoding::class)],
        ]);

        $data['is_rtl'] = $request->boolean('is_rtl');
        $data['ui_enabled'] = $request->boolean('ui_enabled');
        $data['sms_enabled'] = $request->boolean('sms_enabled');
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
