<?php

namespace App\Http\Controllers;

use App\Enums\TipAudience;
use App\Models\Language;
use App\Models\WeeklyTip;
use App\Services\SmsLength;
use App\Services\WeeklyTipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WeeklyTipController extends Controller
{
    public function __construct(private WeeklyTipService $tips) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', WeeklyTip::class);
        $query = WeeklyTip::query()->orderBy('audience')->orderBy('week_number');
        if ($request->filled('audience')) {
            $query->where('audience', $request->string('audience'));
        }

        return view('settings.tips.index', [
            'tips' => $query->paginate(30)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', WeeklyTip::class);

        return view('settings.tips.form', [
            'tip' => new WeeklyTip,
            'languages' => Language::query()->orderBy('name')->get(),
            'measure' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', WeeklyTip::class);
        $this->tips->save($this->validated($request));

        return redirect()->route('settings.tips.index')->with('success', __('settings.saved'));
    }

    public function edit(WeeklyTip $weeklyTip): View
    {
        $this->authorize('update', $weeklyTip);
        $language = Language::query()->where('code', $weeklyTip->language_code)->first();

        return view('settings.tips.form', [
            'tip' => $weeklyTip,
            'languages' => Language::query()->orderBy('name')->get(),
            'measure' => $language ? SmsLength::measure($weeklyTip->body, $language->sms_encoding) : null,
        ]);
    }

    public function update(Request $request, WeeklyTip $weeklyTip): RedirectResponse
    {
        $this->authorize('update', $weeklyTip);
        $this->tips->save($this->validated($request), $weeklyTip);

        return redirect()->route('settings.tips.index')->with('success', __('settings.saved'));
    }

    public function approve(Request $request, WeeklyTip $weeklyTip): RedirectResponse
    {
        $this->authorize('approve', $weeklyTip);
        $this->tips->approve($weeklyTip, $request->boolean('privacy_confirmed'));

        return back()->with('success', __('settings.approved'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'audience' => ['required', Rule::enum(TipAudience::class)],
            'week_number' => ['required', 'integer'],
            'language_code' => ['required', 'exists:languages,code'],
            'body' => ['required', 'string'],
            'source' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
