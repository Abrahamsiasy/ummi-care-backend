<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ContentStatus;
use App\Enums\TipAudience;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MotherScheduleResource;
use App\Http\Resources\Api\V1\MotherSummaryResource;
use App\Http\Resources\Api\V1\MotherTipResource;
use App\Http\Resources\Api\V1\MotherVisitResource;
use App\Models\ScheduleItem;
use App\Models\Visit;
use App\Models\WeeklyTip;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MotherAppController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        Auth::shouldUse('mother');
        $mother = $request->user()->mother()->with(['facility', 'primaryMidwife', 'activePregnancy', 'babies'])->first();
        $next = ScheduleItem::query()
            ->where('mother_id', $mother->id)
            ->open()
            ->orderBy('due_date')
            ->limit(3)
            ->get();

        $baby = $mother->babies->sortByDesc('birth_date')->first();
        $payload = [
            'name' => $mother->displayName(),
            'clinic' => $mother->facility?->name,
            'primary_midwife_name' => $mother->primaryMidwife?->displayName(),
            'primary_midwife_phone' => $mother->primaryMidwife?->phone,
            'weeks_pregnant' => $mother->activePregnancy?->gestationalAgeToday()['weeks'],
            'baby_age_days' => $baby?->ageDays(),
            'next_schedule' => MotherScheduleResource::collection($next)->resolve(),
        ];

        return ApiResponse::ok((new MotherSummaryResource($payload))->resolve());
    }

    public function schedule(Request $request): JsonResponse
    {
        $mother = $request->user()->mother;
        $items = ScheduleItem::query()->where('mother_id', $mother->id)->orderBy('due_date')->get();

        return ApiResponse::ok(MotherScheduleResource::collection($items)->resolve());
    }

    public function visits(Request $request): JsonResponse
    {
        $mother = $request->user()->mother;
        $visits = Visit::query()->where('mother_id', $mother->id)->with('facility')->orderByDesc('visit_date')->get();

        return ApiResponse::ok(MotherVisitResource::collection($visits)->resolve());
    }

    public function tips(Request $request): JsonResponse
    {
        $mother = $request->user()->mother()->with(['activePregnancy', 'babies'])->first();
        $language = $mother->preferred_language_code ?: 'en';
        $audience = $mother->activePregnancy ? TipAudience::Pregnancy : TipAudience::Baby;
        $week = $mother->activePregnancy
            ? $mother->activePregnancy->gestationalAgeToday()['weeks']
            : (int) floor(($mother->babies->sortByDesc('birth_date')->first()?->ageDays() ?? 0) / 7);

        $tips = WeeklyTip::query()
            ->where('status', ContentStatus::Approved)
            ->where('language_code', $language)
            ->where('audience', $audience)
            ->where('week_number', '<=', max($week, 1))
            ->orderByDesc('week_number')
            ->limit(5)
            ->get();

        if ($tips->isEmpty() && $language !== 'en') {
            $tips = WeeklyTip::query()
                ->where('status', ContentStatus::Approved)
                ->where('language_code', 'en')
                ->where('audience', $audience)
                ->where('week_number', '<=', max($week, 1))
                ->orderByDesc('week_number')
                ->limit(5)
                ->get();
        }

        return ApiResponse::ok(MotherTipResource::collection($tips)->resolve());
    }
}
