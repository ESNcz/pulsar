<?php

namespace App\Support\Esn;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Reads ESN Accounts (accounts.esn.org): the lists of national organisations and local sections, and logo images.
 * Called only by the setup and the refetch button in Settings → Organisation (App\Support\Esn\EsnData).
 */
class EsnAccounts
{
    /** Largest logo accepted. */
    public const int MAX_LOGO_BYTES = 5 * 1024 * 1024;

    /** Logo types accepted, with their file extension (no SVG: it could carry scripts). */
    public const array LOGO_TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    /**
     * @return list<array<string, mixed>>
     */
    public function countries(): array
    {
        return $this->list('/api/v2/countries');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function sections(): array
    {
        return $this->list('/api/v2/sections');
    }

    /**
     * Downloads a logo; only https URLs and the image types above.
     *
     * @return array{body: string, extension: string}
     */
    public function logo(string $url): array
    {
        if (! str_starts_with($url, 'https://')) {
            throw new EsnAccountsUnavailable("The logo address is not https: {$url}");
        }

        $response = $this->send(fn (PendingRequest $request): Response => $request->get($url), 'the logo');
        $type = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
        $body = $response->body();

        if (! isset(self::LOGO_TYPES[$type])) {
            throw new EsnAccountsUnavailable("The logo is not a PNG, JPEG, WebP or GIF image ({$type}).");
        }

        if ($body === '' || strlen($body) > self::MAX_LOGO_BYTES) {
            throw new EsnAccountsUnavailable('The logo is empty or larger than 5 MB.');
        }

        return ['body' => $body, 'extension' => self::LOGO_TYPES[$type]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(string $path): array
    {
        $url = rtrim((string) config('pulsar.esn_accounts.url'), '/').$path;
        $data = $this->send(fn (PendingRequest $request): Response => $request->acceptJson()->get($url), $url)->json();

        $items = is_array($data) ? array_values(array_filter($data, fn (mixed $item): bool => is_array($item) && is_string($item['code'] ?? null))) : [];

        if ($items === []) {
            throw new EsnAccountsUnavailable("{$url} returned no organisations.");
        }

        return $items;
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    private function send(callable $call, string $what): Response
    {
        try {
            $response = $call(Http::timeout((int) config('pulsar.esn_accounts.timeout', 30))->withUserAgent('Pulsar')->retry(2, 1000, throw: false));
        } catch (ConnectionException $exception) {
            throw new EsnAccountsUnavailable("Cannot reach ESN Accounts for {$what}: {$exception->getMessage()}", previous: $exception);
        }

        if ($response->failed()) {
            $blocked = $response->status() === 403 && str_contains($response->body(), 'Just a moment');

            throw new EsnAccountsUnavailable($blocked
                ? 'ESN Accounts refused the request (Cloudflare challenge) – ask ESN IT to allow this server.'
                : "ESN Accounts answered {$response->status()} for {$what}.");
        }

        return $response;
    }
}
