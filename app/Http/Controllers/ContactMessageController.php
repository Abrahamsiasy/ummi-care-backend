<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use App\Models\MailboxMessage;
use App\Rules\RichTextBody;
use App\Services\ContactInboxService;
use App\Services\HtmlContent;
use App\Services\MailSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ContactMessage::class);

        $folder = $request->string('folder', 'inbox')->toString();
        if (! in_array($folder, ['inbox', 'unread', 'sent'], true)) {
            $folder = 'inbox';
        }

        $search = trim($request->string('q')->toString());
        $counts = $this->counts();

        if ($folder === 'sent') {
            return view('contact-messages.sent', [
                'items' => $this->sentItems($request, $search),
                'folder' => $folder,
                'search' => $search,
                ...$counts,
            ]);
        }

        $messages = ContactMessage::query()
            ->withCount('replies')
            ->when($folder === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('organisation', 'like', '%'.$search.'%')
                        ->orWhere('message', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('contact-messages.index', [
            'messages' => $messages,
            'folder' => $folder,
            'search' => $search,
            ...$counts,
        ]);
    }

    public function show(ContactMessage $contactMessage, MailSettingsService $mail): View
    {
        $this->authorize('view', $contactMessage);

        $contactMessage->markRead();
        $contactMessage->load(['replies.user']);

        return view('contact-messages.show', [
            'message' => $contactMessage,
            'canSend' => $mail->canSend(),
            'previous' => ContactMessage::query()->where('id', '>', $contactMessage->id)->orderBy('id')->first(),
            'next' => ContactMessage::query()->where('id', '<', $contactMessage->id)->orderByDesc('id')->first(),
            ...$this->counts(),
        ]);
    }

    public function compose(ContactMessage $contactMessage, MailSettingsService $mail): View
    {
        $this->authorize('reply', $contactMessage);

        $contactMessage->markRead();

        return view('contact-messages.compose', [
            'message' => $contactMessage,
            'canSend' => $mail->canSend(),
            ...$this->counts(),
        ]);
    }

    public function create(MailSettingsService $mail): View
    {
        $this->authorize('create', MailboxMessage::class);

        return view('contact-messages.create', [
            'canSend' => $mail->canSend(),
            ...$this->counts(),
        ]);
    }

    public function send(Request $request, ContactInboxService $inbox, MailSettingsService $mail): RedirectResponse
    {
        $this->authorize('create', MailboxMessage::class);

        $data = $request->validate([
            'to_email' => ['required', 'email', 'max:150'],
            'to_name' => ['nullable', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:20000', new RichTextBody],
        ]);
        $data['body'] = app(HtmlContent::class)->sanitize($data['body']);

        if (! $mail->canSend()) {
            return back()->withErrors(['body' => __('landing.admin_compose_unconfigured')])->withInput();
        }

        $message = $inbox->compose($request->user(), $data);

        if ($message->status !== 'sent') {
            return redirect()
                ->route('contact-messages.sent.show', $message)
                ->withErrors(['body' => __('landing.admin_compose_failed')]);
        }

        return redirect()
            ->route('contact-messages.sent.show', $message)
            ->with('success', __('landing.admin_compose_sent'));
    }

    public function showSent(MailboxMessage $mailboxMessage): View
    {
        $this->authorize('view', $mailboxMessage);

        return view('contact-messages.sent-show', [
            'mailboxMessage' => $mailboxMessage,
            ...$this->counts(),
        ]);
    }

    public function reply(Request $request, ContactMessage $contactMessage, ContactInboxService $inbox, MailSettingsService $mail): RedirectResponse
    {
        $this->authorize('reply', $contactMessage);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:20000', new RichTextBody],
        ]);
        $data['body'] = app(HtmlContent::class)->sanitize($data['body']);

        if (! $mail->canSend()) {
            return back()->withErrors(['body' => __('landing.admin_reply_unconfigured')])->withInput();
        }

        $reply = $inbox->reply($contactMessage, $request->user(), $data['body']);

        if ($reply->status !== 'sent') {
            return back()->withErrors(['body' => __('landing.admin_reply_failed')]);
        }

        return redirect()
            ->route('contact-messages.show', $contactMessage)
            ->with('success', __('landing.admin_reply_sent'));
    }

    /**
     * @return array{unreadCount: int, sentCount: int, inboxCount: int}
     */
    private function counts(): array
    {
        return [
            'unreadCount' => ContactMessage::query()->whereNull('read_at')->count(),
            'sentCount' => ContactMessageReply::query()->count() + MailboxMessage::query()->count(),
            'inboxCount' => ContactMessage::query()->count(),
        ];
    }

    private function sentItems(Request $request, string $search): LengthAwarePaginator
    {
        $replies = ContactMessageReply::query()
            ->with('contactMessage')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('body', 'like', '%'.$search.'%')
                        ->orWhereHas('contactMessage', function ($message) use ($search): void {
                            $message->where('name', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%')
                                ->orWhere('organisation', 'like', '%'.$search.'%');
                        });
                });
            })
            ->latest()
            ->get()
            ->map(fn (ContactMessageReply $reply): array => [
                'kind' => 'reply',
                'to' => $reply->contactMessage?->name ?: $reply->contactMessage?->email,
                'email' => $reply->contactMessage?->email,
                'subject' => __('landing.mail_reply_subject'),
                'body' => $reply->body,
                'status' => $reply->status,
                'at' => $reply->sent_at ?? $reply->created_at,
                'url' => $reply->contactMessage ? route('contact-messages.show', $reply->contactMessage) : route('contact-messages.index', ['folder' => 'sent']),
            ]);

        $composed = MailboxMessage::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('to_email', 'like', '%'.$search.'%')
                        ->orWhere('to_name', 'like', '%'.$search.'%')
                        ->orWhere('subject', 'like', '%'.$search.'%')
                        ->orWhere('body', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->get()
            ->map(fn (MailboxMessage $message): array => [
                'kind' => 'compose',
                'to' => $message->to_name ?: $message->to_email,
                'email' => $message->to_email,
                'subject' => $message->subject,
                'body' => $message->body,
                'status' => $message->status,
                'at' => $message->sent_at ?? $message->created_at,
                'url' => route('contact-messages.sent.show', $message),
            ]);

        $items = $replies->concat($composed)
            ->sortByDesc(fn (array $item) => optional($item['at'])->timestamp ?? 0)
            ->values();

        $page = max(1, (int) $request->integer('page', 1));
        $perPage = 20;

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
    }
}
