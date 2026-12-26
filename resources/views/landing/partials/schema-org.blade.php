@php
    $orgName = $website['organisation'] !== '' ? $website['organisation'] : $appName;
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => url('/').'#organization',
                'name' => $orgName,
                'url' => url('/'),
                'logo' => ! empty($logo) ? asset('storage/'.$logo) : url('images/landing/hero-mother-baby.webp'),
                'description' => __('landing.meta_description'),
                'areaServed' => [
                    '@type' => 'Country',
                    'name' => $website['country'] !== '' ? $website['country'] : 'South Sudan',
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => url('/').'#website',
                'name' => $appName,
                'url' => url('/'),
                'description' => $website['seo_description'] ?: __('landing.meta_description'),
                'publisher' => ['@id' => url('/').'#organization'],
                'inLanguage' => str_replace('_', '-', app()->getLocale()),
            ],
        ],
    ];

    if ($website['contact_email'] !== '') {
        $schema['@graph'][0]['email'] = $website['contact_email'];
    }
    if ($website['contact_phone'] !== '') {
        $schema['@graph'][0]['telephone'] = $website['contact_phone'];
    }
    if ($website['address'] !== '' || $website['city'] !== '') {
        $schema['@graph'][0]['address'] = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $website['address'] ?: null,
            'addressLocality' => $website['city'] ?: null,
            'addressCountry' => $website['country'] ?: 'South Sudan',
        ]);
    }
@endphp
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
