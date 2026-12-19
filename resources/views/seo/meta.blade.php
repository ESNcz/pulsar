{{--
    SEO tags for <head>. Usage: @include('seo.meta', ['seo' => app(\App\Support\Seo\PageSeo::class)->for($page)])
    @var array $seo see PageSeo::for()
--}}
<title>{{ $seo['title'] }}</title>
@if ($seo['description'])
    <meta name="description" content="{{ $seo['description'] }}">
@endif
@if ($seo['keywords'])
    <meta name="keywords" content="{{ $seo['keywords'] }}">
@endif
<meta name="robots" content="{{ $seo['robots'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
<meta name="theme-color" content="{{ $seo['theme_color'] }}">

<meta property="og:type" content="{{ $seo['og_type'] }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
<meta property="og:site_name" content="{{ $seo['site_name'] }}">
@if ($seo['description'])
    <meta property="og:description" content="{{ $seo['description'] }}">
@endif
@if ($seo['image'])
    <meta property="og:image" content="{{ $seo['image'] }}">
@endif

<meta name="twitter:card" content="{{ $seo['twitter_card'] }}">
<meta name="twitter:title" content="{{ $seo['title'] }}">
@if ($seo['description'])
    <meta name="twitter:description" content="{{ $seo['description'] }}">
@endif
@if ($seo['image'])
    <meta name="twitter:image" content="{{ $seo['image'] }}">
@endif
@if ($seo['twitter_site'])
    <meta name="twitter:site" content="{{ $seo['twitter_site'] }}">
@endif
