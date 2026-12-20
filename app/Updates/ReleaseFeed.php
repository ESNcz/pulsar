<?php

namespace App\Updates;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Reads the latest published Pulsar release from GitHub (no account or token needed).
 */
final class ReleaseFeed
{
    public function latest(): Release
    {
        $repository = (string) config('pulsar.updates.repository');
        $url = rtrim((string) config('pulsar.updates.api_url'), '/')."/repos/{$repository}/releases/latest";

        try {
            $response = Http::acceptJson()
                ->withUserAgent('Pulsar-Updater')
                ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28'])
                ->timeout(15)
                ->get($url);
        } catch (Throwable $exception) {
            throw new RuntimeException('Cannot reach GitHub: '.$exception->getMessage(), previous: $exception);
        }

        if ($response->notFound()) {
            throw new RuntimeException("No published release found in {$repository}.");
        }

        if ($response->failed()) {
            throw new RuntimeException("GitHub answered HTTP {$response->status()} for {$repository}.");
        }

        return Release::fromGitHub((array) $response->json());
    }
}
