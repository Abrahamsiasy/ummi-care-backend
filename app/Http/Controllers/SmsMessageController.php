<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\ContentStatus;
use App\Enums\SmsStatus;
use App\Enums\SmsType;
use App\Http\Requests\SendManualSmsRequest;
use App\Models\Facility;
use App\Models\MessageTemplate;
use App\Models\Mother;
use App\Models\SmsInboundMessage;
use App\Models\SmsMessage;
use App\Services\AuditLogger;
use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsMessageController extends Controller
{
    public function __construct(
        private SmsService $sms,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', SmsMessage::class);

        $query = SmsMessage::query()->visibleTo($request->user())->with(['mother.facility']);
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('type')) {
            $query->where('message_type', $request->string('type'));
        }
        if ($request->filled('facility_id')) {
            $query->whereHas('mother', fn ($mother) => $mother->where('facility_id', $request->integer('facility_id')));
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->string('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->string('to'));
        }

        return view('sms.index', [
            'messages' => $query->latest('id')->paginate(30)->withQueryString(),
            'totals' => $this->sms->dailyTotals($request->input('from') ?: null),
            'statuses' => SmsStatus::cases(),
            'types' => SmsType::cases(),
            'facilities' => Facility::query()->orderBy('name')->get(),
            'unmatched' => SmsInboundMessage::query()->whereNull('mother_id')->latest('id')->limit(20)->get(),
        ]);
    }

    public function show(SmsMessage $smsMessage): View
    {
        $this->authorize('view', $smsMessage);
        $this->audit->write(AuditAction::Viewed, $smsMessage);
        $smsMessage->load(['mother', 'baby', 'template', 'weeklyTip', 'scheduleItem', 'receipts']);

        return view('sms.show', ['message' => $smsMessage]);
    }

    public function storeManual(SendManualSmsRequest $request, Mother $mother): RedirectResponse
    {
        $this->authorize('sendManual', $mother);
        $template = MessageTemplate::query()->findOrFail($request->integer('message_template_id'));
        $this->sms->queueManual($mother, $template, $request->user());

        return redirect()->route('mothers.show', [$mother, 'tab' => 'messages'])->with('success', __('sms.queued_ok'));
    }

    public function approvedTemplates(): array
    {
        return MessageTemplate::query()
            ->where('status', ContentStatus::Approved)
            ->orderBy('key')
            ->get()
            ->all();
    }
}
