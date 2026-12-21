{{--
    Frame of every visitor page: colour stripe, header with the navigation, the page, footer.
    $siteMenu and $siteOrganisation come from App\View\Composers\SiteComposer; :menu / :organisation override them
    (the styleguide passes sample data).
--}}
@props(['title' => null, 'menu' => null, 'organisation' => null])

@php
    $menu ??= $siteMenu;
    $organisation ??= $siteOrganisation;
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @isset($head)
            {{ $head }}
        @else
            <title>{{ $title ? $title.' – '.$organisation['name'] : $organisation['name'] }}</title>
        @endisset
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-dvh flex-col">
        <a href="#content" class="sr-only z-50 rounded-sm bg-primary px-4 py-3 font-bold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">
            Skip to content
        </a>

        <x-site.header :menu="$menu" :organisation="$organisation" />

        <main id="content" class="flex-1">
            {{ $slot }}
        </main>

        <x-site.footer :organisation="$organisation" />
    </body>
</html>
