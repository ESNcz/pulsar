{{--
    Every client error (400–499), inside the site frame so the navigation and footer stay usable.
    App\Exceptions\Handler sends all 4xx here; the text depends on the status code.
--}}
@php
    $code = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 404;
    [$title, $message] = match ($code) {
        401, 403 => ['Access denied', 'You do not have permission to open this page.'],
        404, 410 => ['Page not found', 'The page you are looking for does not exist or has moved. Check the address, or start again from the homepage or the menu above.'],
        419 => ['Page expired', 'The page was open for too long. Go back, reload it and try again.'],
        429 => ['Too many requests', 'You sent too many requests in a short time. Wait a minute, then try again.'],
        default => ['Something is wrong with this request', 'The page could not be shown. Check the address, or start again from the homepage.'],
    };
@endphp

<x-site.error :code="$code" :title="$title">{{ $message }}</x-site.error>
