@php
    $faq = [];
    for ($i = 1; $i <= 12; $i++) {
        $faq[] = [
            '@type' => 'Question',
            'name' => __('landing.faq_'.$i.'_q'),
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => __('landing.faq_'.$i.'_a'),
            ],
        ];
    }
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faq,
    ];
@endphp
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
