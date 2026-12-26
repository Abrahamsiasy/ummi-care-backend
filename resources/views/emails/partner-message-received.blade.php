<x-mail::message>
# {{ __('landing.mail_notify_heading') }}

**{{ __('landing.admin_from') }}:** {{ $contactMessage->name }}  
**{{ __('landing.admin_organisation') }}:** {{ $contactMessage->organisation }}  
@if ($contactMessage->organisation_type)
**{{ __('landing.contact_organisation_type') }}:** {{ __('landing.organisation_type_'.$contactMessage->organisation_type) }}  
@endif
@if ($contactMessage->interested_in)
**{{ __('landing.contact_interested_in') }}:** {{ __('landing.interested_in_'.$contactMessage->interested_in) }}  
@endif
**{{ __('landing.admin_email') }}:** {{ $contactMessage->email }}

{{ $contactMessage->message }}

<x-mail::button :url="route('contact-messages.show', $contactMessage)">
{{ __('landing.mail_open_inbox') }}
</x-mail::button>

{{ __('landing.mail_notify_footer') }}
</x-mail::message>
