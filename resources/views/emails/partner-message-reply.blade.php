<x-mail::message>
# {{ __('landing.mail_reply_heading') }}

{!! app(\App\Services\HtmlContent::class)->render($reply->body) !!}

---

{{ __('landing.mail_reply_original') }}

**{{ __('landing.admin_from') }}:** {{ $contactMessage->name }}  
**{{ __('landing.admin_organisation') }}:** {{ $contactMessage->organisation }}

{{ $contactMessage->message }}
</x-mail::message>
