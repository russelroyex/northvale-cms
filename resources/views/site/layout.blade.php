@php
    $chrome = function (array $c) use ($page) {
        $key = $page->template === 'legal' ? 'legal:' . $page->slug : $page->template;
        return array_merge($c, $c['_default'] ?? [], $c['_variants'][$key] ?? []);
    };
    $ts = $themeSettings ?? [];
    $pageDiv = $manifest['page_div'] ?? ['class' => 'page__div'];
    if (!empty($ts['accent'])) {
        $pageDiv['style'] = preg_replace('/--ac:\s*[^;]+;?/', '--ac: ' . $ts['accent'] . ';', $pageDiv['style'] ?? '');
    }
    $assetV = fn ($p) => asset($p) . '?v=' . (@filemtime(public_path($p)) ?: 1);
    $favicon = setting('site.favicon') ?: '/themes/' . $theme . '/favicon.svg';
    $siteName = setting('seo.organization_name', 'Northvale');
    $jsonld = $seo['jsonld'] ?? ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $siteName, 'url' => url('/'),
        'logo' => url($favicon), 'description' => setting_l('seo.default_description')];
@endphp
<!DOCTYPE html>
<html lang="{{ $lang ?? 'en' }}" dir="{{ $dir ?? 'ltr' }}"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<meta name="robots" content="{{ $isPreview ? 'noindex, nofollow' : $seo['robots'] }}">
<meta name="author" content="{{ $siteName }}">
<meta name="theme-color" content="{{ $manifest['theme_color'] ?? '#1B3150' }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
@foreach(($i18n['alternates'] ?? []) as $hl => $href)<link rel="alternate" hreflang="{{ $hl }}" href="{{ $href }}">
@endforeach
@if(!empty($i18n['alternates']))<link rel="alternate" hreflang="x-default" href="{{ $i18n['alternates']['en'] }}">
@endif
<link rel="icon" type="{{ str_ends_with($favicon, '.svg') ? 'image/svg+xml' : 'image/png' }}" href="{{ $favicon }}">
<link rel="apple-touch-icon" href="{{ $favicon }}">
<meta property="og:type" content="{{ $seo['og_type'] }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $seo['og_title'] }}">
<meta property="og:description" content="{{ $seo['og_description'] }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
<meta property="og:locale" content="{{ ($lang ?? 'en') === 'ar' ? 'ar_AE' : 'en_US' }}">
@if($seo['og_image'])<meta property="og:image" content="{{ $seo['og_image'] }}">
@endif
@if($seo['published_time'])<meta property="article:published_time" content="{{ $seo['published_time'] }}">
@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo['og_title'] }}">
<meta name="twitter:description" content="{{ $seo['og_description'] }}">
@if($seo['og_image'])<meta name="twitter:image" content="{{ $seo['og_image'] }}">
@endif
<script type="application/ld+json">{!! json_encode($jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<link rel="stylesheet" href="{{ $assetV($manifest['fonts_css']) }}">
@foreach($extraFonts ?? [] as $f)<link rel="stylesheet" href="{{ $assetV($f) }}">
@endforeach
@foreach($css as $href)
<link rel="stylesheet" href="{{ $assetV(\App\Cms\ThemeStyle::cssPath($theme, $href, $ts)) }}">
@endforeach
@include('site.partials.theme-overrides')
<script>try{localStorage.setItem('nv-lang',@json($lang ?? 'en'));@if(!($i18n['dark_mode'] ?? true))localStorage.removeItem('nv-dark');@endif}catch(e){}</script>
@if(!($i18n['dark_mode'] ?? true) || !($i18n['arabic'] ?? false))
<style>@if(!($i18n['dark_mode'] ?? true))header button[aria-label="Toggle dark mode"],.nv-mnav button[aria-label="Toggle dark mode"]{display:none!important}@endif @if(!($i18n['arabic'] ?? false))header button[aria-label="Language"],.nv-mnav button[aria-label="Language"]{display:none!important}@endif</style>
@endif
@if(!$isPreview && setting('analytics.ga4_id'))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('analytics.ga4_id') }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',@json(setting('analytics.ga4_id')));</script>
@endif
@if(!$isPreview){!! setting('scripts.head') !!}@endif
</head>
<body>
@if(($ts['preloader'] ?? true))@include("themes::{$theme}.chrome.preloader")@endif
<div @foreach($pageDiv as $a => $v){{ $a }}="{{ $v }}" @endforeach>@include("themes::{$theme}.chrome.header", ['c' => $chrome($header)])
@foreach($sections as $s)
@include($s['view'], ['c' => $s['c']])
@if(isset($s['c']['_pager']) && $s['c']['_pager']->hasPages())@include('site.partials.pagination', ['pager' => $s['c']['_pager']])@endif
@endforeach
@include("themes::{$theme}.chrome.footer", ['c' => $chrome($footer)])@include("themes::{$theme}.chrome.backtop")</div>
@include('site.partials.mobile-nav', ['menu' => $menus['header'] ?? []])
@if($isPreview)@include('site.partials.preview-bar')@endif
@if(!$isPreview && \App\Support\Demo::enabled())@include('site.partials.demo-bar')@endif
<script src="{{ $assetV($manifest['js'][0]) }}"></script>
<script src="{{ $assetV('cms/nv-i18n.js') }}" data-lang="{{ $lang ?? 'en' }}" data-dir="{{ $dir ?? 'ltr' }}" data-switch="{{ $i18n['switch'] ?? '/' }}" data-arabic="{{ ($i18n['arabic'] ?? false) ? 1 : 0 }}" data-dark="{{ ($i18n['dark_mode'] ?? true) ? 1 : 0 }}"></script>
<script src="{{ $assetV('cms/nv-forms.js') }}" data-recaptcha="{{ setting('recaptcha.enabled') ? setting('recaptcha.site_key') : '' }}"></script>
@if(!$isPreview && setting('analytics.enabled'))<script src="{{ $assetV('cms/nv-track.js') }}" data-endpoint="{{ route('analytics.collect') }}" defer></script>@endif
@if(!$isPreview){!! setting('scripts.body') !!}@endif
</body></html>
