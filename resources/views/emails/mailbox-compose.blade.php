<x-mail::message>
{!! app(\App\Services\HtmlContent::class)->render($mailboxMessage->body) !!}
</x-mail::message>
