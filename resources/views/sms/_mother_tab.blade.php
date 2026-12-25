@php
    $templates = \App\Models\MessageTemplate::query()->where('status', \App\Enums\ContentStatus::Approved)->orderBy('key')->get();
@endphp
@can('sendManual', $mother)
    <form method="POST" action="{{ route('mothers.sms.store', $mother) }}" class="mb-3">
        @csrf
        <label class="form-label">{{ __('sms.template') }}</label>
        <select class="form-select mb-2" name="message_template_id" required>
            @foreach ($templates as $template)
                <option value="{{ $template->id }}">{{ $template->key->value }} ({{ $template->language_code }})</option>
            @endforeach
        </select>
        <button class="btn btn-primary">{{ __('sms.send_manual') }}</button>
    </form>
@endcan
<x-table :headers="[__('sms.date'), __('sms.type'), __('sms.status'), __('sms.language'), '']" :empty="$smsMessages->isEmpty()" :emptyMessage="__('sms.no_messages')">
    @foreach ($smsMessages as $message)
        <tr>
            <td>{{ $message->created_at?->timezone(config('app.display_timezone', 'Africa/Juba')) }}</td>
            <td>{{ $message->message_type->value }}</td>
            <td>{{ $message->status->value }}@if ($message->skip_reason) ({{ $message->skip_reason }})@endif</td>
            <td>{{ $message->language_code }}</td>
            <td>
                @can('view', $message)
                    <a href="{{ route('sms.show', $message) }}">{{ __('sms.detail') }}</a>
                @else
                    {{ $message->body }}
                @endcan
            </td>
        </tr>
    @endforeach
</x-table>
@if ($inboundMessages->isNotEmpty())
    <h6 class="mt-3">{{ __('sms.inbound') }}</h6>
    <x-table :headers="[__('sms.date'), __('sms.body'), __('sms.stop')]">
        @foreach ($inboundMessages as $row)
            <tr>
                <td>{{ $row->received_at?->timezone(config('app.display_timezone', 'Africa/Juba')) }}</td>
                <td>{{ $row->body }}</td>
                <td>{{ $row->is_stop ? __('sms.stop') : '—' }}</td>
            </tr>
        @endforeach
    </x-table>
@endif
