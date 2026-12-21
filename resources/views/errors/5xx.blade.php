{{--
    Every server error (500–599), including maintenance while an update runs (php artisan down → 503).
    App\Exceptions\Handler sends all 5xx here. It must work when the app itself is broken: no menu, no built assets
    (styles inline, mirroring resources/css/app.css), the database only for the name (with a fallback).
--}}
@php
    $code = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;
    [$title, $message] = $code === 503
        ? ['Back in a moment', 'The site is being updated or is briefly unavailable. Please try again in a minute.']
        : ['Something went wrong', 'The page could not be shown because of an error on our side. Please try again in a few minutes.'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100dvh; display: flex; flex-direction: column; background: #fff; color: #000;
            font: 1rem/1.5rem 'Lato', ui-sans-serif, system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        .stripe { height: 0.375rem; background: linear-gradient(90deg, #00aeef 0 20%, #ec008c 20% 40%, #7ac143 40% 60%,
            #f47b20 60% 80%, #2e3192 80% 100%); }
        .container { width: 100%; max-width: 76rem; margin: 0 auto; padding: 0 1.25rem; }
        header .container { height: 5.5rem; display: flex; align-items: center; }
        .name { font: 600 1.75rem/2.25rem 'Kelson Sans', 'Oswald', 'Arial Narrow', sans-serif; color: #000; text-decoration: none; }
        main { flex: 1; }
        .content { max-width: 42rem; padding: 5rem 0 7rem; }
        .code { margin: 0; font: 700 3.5rem/4rem 'Kelson Sans', 'Oswald', 'Arial Narrow', sans-serif; color: #2e3192; }
        .code-stripe { display: block; width: 6rem; margin-top: 0.5rem; border-radius: 9999px; }
        .eyebrow { margin: 1rem 0 0; font-size: 0.75rem; line-height: 1rem; font-weight: 700; letter-spacing: 0.1em;
            text-transform: uppercase; color: #4a5060; }
        h1 { margin: 0.5rem 0 0; font: 600 3rem/3.5rem 'Kelson Sans', 'Oswald', 'Arial Narrow', sans-serif; }
        .lead { margin: 1rem 0 0; font-size: 1.25rem; line-height: 2rem; color: #4a5060; }
        .actions { margin-top: 2rem; display: flex; flex-wrap: wrap; gap: 1rem; }
        .button { display: inline-flex; align-items: center; height: 3rem; padding: 0 1.5rem; border-radius: 0.25rem;
            font-weight: 700; text-decoration: none; cursor: pointer; border: 2px solid #2e3192; }
        .solid { background: #2e3192; color: #fff; } .solid:hover { background: #23266f; border-color: #23266f; }
        .outline { color: #2e3192; } .outline:hover { background: #2e3192; color: #fff; }
        :focus-visible { outline: 2px solid #00aeef; outline-offset: 2px; }
        footer { background: #f3f6fa; }
        footer .container { padding-top: 1rem; padding-bottom: 1rem; font-size: 0.75rem; line-height: 1rem; color: #4a5060; }
        @media (width < 48rem) {
            .code { font-size: 2.5rem; line-height: 3rem; }
            h1 { font-size: 2.25rem; line-height: 2.75rem; }
            .lead { font-size: 1.125rem; line-height: 1.75rem; }
            .content { padding: 3rem 0 5rem; }
        }
    </style>
</head>
<body>
    <div class="stripe"></div>
    @php
    // The organisation's name when the database answers, else APP_NAME – never a second error.
    $siteName = rescue(fn (): string => app(\App\Support\Organisation::class)->name(), (string) config('app.name'), false);
@endphp
<header><div class="container"><a class="name" href="/">{{ $siteName }}</a></div></header>
    <main>
        <div class="container">
            <div class="content">
                <p class="code" aria-hidden="true">{{ $code }}</p>
                <span class="stripe code-stripe" aria-hidden="true"></span>
                <p class="eyebrow">Error {{ $code }}</p>
                <h1>{{ $title }}</h1>
                <p class="lead">{{ $message }}</p>
                <div class="actions">
                    <a class="button solid" href="">Try again</a>
                    <a class="button outline" href="/">Go to the homepage</a>
                </div>
            </div>
        </div>
    </main>
    <footer><div class="container">Erasmus Student Network</div></footer>
    <div class="stripe"></div>
</body>
</html>
