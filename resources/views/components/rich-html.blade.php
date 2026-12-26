@props(['body' => ''])

<div {{ $attributes->class(['uc-richtext-body']) }}>
    {!! app(\App\Services\HtmlContent::class)->render($body) !!}
</div>
