<x-mail::message>
# {{ __('landing.mail_notify_heading') }}

**{{ __('landing.admin_from') }}:** {{ $contactMessage->name }}  
**{{ __('landing.admin_organisation') }}:** {{ $contactMessage->organisation }}  
**{{ __('landing.admin_email') }}:** {{ $contactMessage->email }}

{{ $contactMessage->message }}

<x-mail::button :url="route('contact-messages.show', $contactMessage)">
{{ __('landing.mail_open_inbox') }}
</x-mail::button>

{{ __('landing.mail_notify_footer') }}
</x-mail::message>
