<?php

namespace App\Http\Controllers;

use App\Enums\ConsentType;
use App\Models\ConsentText;
use App\Models\Language;
use App\Services\ConsentTextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConsentTextController extends Controller
{
    public function __construct(private ConsentTextService $texts) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ConsentText::class);

        $query = ConsentText::query()->orderByDesc('id');
        if ($request->filled('consent_type')) {
            $query->where('consent_type', $request->string('consent_type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return view('settings.consent.index', [
            'texts' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', ConsentText::class);

        return view('settings.consent.form', [
            'text' => new ConsentText,
            'languages' => Language::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', ConsentText::class);
        $this->texts->create($request->validate([
            'consent_type' => ['required', Rule::enum(ConsentType::class)],
            'language_code' => ['required', 'exists:languages,code'],
            'body' => ['required', 'string'],
        ]));

        return redirect()->route('settings.consent.index')->with('success', __('settings.saved'));
    }

    public function edit(ConsentText $consentText): View
    {
        $this->authorize('update', $consentText);

        return view('settings.consent.form', [
            'text' => $consentText,
            'languages' => Language::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, ConsentText $consentText): RedirectResponse
    {
        $this->authorize('update', $consentText);
        $this->texts->update($consentText, $request->validate(['body' => ['required', 'string']]));

        return redirect()->route('settings.consent.index')->with('success', __('settings.saved'));
    }

    public function approve(ConsentText $consentText): RedirectResponse
    {
        $this->authorize('approve', $consentText);
        $this->texts->approve($consentText);

        return back()->with('success', __('settings.approved'));
    }
}
