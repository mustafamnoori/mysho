@props(['seo' => null, 'fallbackTitle' => null])

@php
    $seo = is_array($seo) ? $seo : [];

    $title = trim((string) ($seo['title'] ?? ''));
    if ($title === '') {
        $title = trim((string) ($fallbackTitle ?? '')) ?: 'متجري | أحدث صيحات الموضة';
    }

    $description = trim((string) ($seo['description'] ?? ''));
    $keywords = trim((string) ($seo['keywords'] ?? ''));
    $canonical = trim((string) ($seo['canonical'] ?? ''));
    $robots = trim((string) ($seo['robots'] ?? 'index, follow'));
    $verification = trim((string) ($seo['verification'] ?? ''));

    $og = is_array($seo['og'] ?? null) ? $seo['og'] : [];
    $twitter = is_array($seo['twitter'] ?? null) ? $seo['twitter'] : [];
    $jsonLd = is_array($seo['json_ld'] ?? null) ? array_values(array_filter($seo['json_ld'])) : [];

    $jsonLdPayload = null;
    if ($jsonLd !== []) {
        $encoded = json_encode(
            ['@context' => 'https://schema.org', '@graph' => $jsonLd],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
        );

        $jsonLdPayload = is_string($encoded) ? $encoded : null;
    }

    $nonce = \Illuminate\Support\Facades\Vite::cspNonce();
@endphp

<title>{{ $title }}</title>

@if($description !== '')
    <meta name="description" content="{{ $description }}">
@endif

@if($keywords !== '')
    <meta name="keywords" content="{{ $keywords }}">
@endif

<meta name="robots" content="{{ $robots !== '' ? $robots : 'index, follow' }}">

@if($verification !== '')
    <meta name="google-site-verification" content="{{ $verification }}">
@endif

@if($canonical !== '')
    <link rel="canonical" href="{{ $canonical }}">
@endif

@if($og !== [])
    <meta property="og:type" content="{{ $og['type'] ?? 'website' }}">
    @if(! empty($og['site_name']))
        <meta property="og:site_name" content="{{ $og['site_name'] }}">
    @endif
    <meta property="og:locale" content="{{ $og['locale'] ?? 'ar_IQ' }}">
    <meta property="og:title" content="{{ $og['title'] ?? $title }}">
    @if(! empty($og['description']))
        <meta property="og:description" content="{{ $og['description'] }}">
    @endif
    @if(! empty($og['url']))
        <meta property="og:url" content="{{ $og['url'] }}">
    @endif
    @if(! empty($og['image']))
        <meta property="og:image" content="{{ $og['image'] }}">
        <meta property="og:image:alt" content="{{ $og['title'] ?? $title }}">
    @endif

    {{-- بيانات المنتج في Open Graph (السعر والتوفر والعلامة التجارية) --}}
    @if(array_key_exists('price', $og) && is_numeric($og['price']))
        <meta property="product:price:amount" content="{{ number_format((float) $og['price'], 2, '.', '') }}">
    @endif
    @if(! empty($og['currency']))
        <meta property="product:price:currency" content="{{ $og['currency'] }}">
    @endif
    @if(! empty($og['availability']))
        <meta property="product:availability" content="{{ $og['availability'] }}">
    @endif
    @if(! empty($og['brand']))
        <meta property="product:brand" content="{{ $og['brand'] }}">
    @endif
@endif

@if($twitter !== [])
    <meta name="twitter:card" content="{{ $twitter['card'] ?? 'summary' }}">
    @if(! empty($twitter['site']))
        <meta name="twitter:site" content="{{ $twitter['site'] }}">
    @endif
    <meta name="twitter:title" content="{{ $twitter['title'] ?? $title }}">
    @if(! empty($twitter['description']))
        <meta name="twitter:description" content="{{ $twitter['description'] }}">
    @endif
    @if(! empty($twitter['image']))
        <meta name="twitter:image" content="{{ $twitter['image'] }}">
    @endif
@endif

@if($jsonLdPayload !== null)
    <script type="application/ld+json"@if($nonce) nonce="{{ $nonce }}"@endif>{!! $jsonLdPayload !!}</script>
@endif
