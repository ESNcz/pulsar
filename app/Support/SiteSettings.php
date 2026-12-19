<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Site-wide settings stored in the `settings` table, loaded once per request.
 * Keys are grouped by prefix, e.g. "seo.site_title".
 */
class SiteSettings
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return blank($value) ? $default : $value;
    }

    /**
     * Settings under a prefix, without it: group('seo') → ['site_title' => …].
     *
     * @return array<string, mixed>
     */
    public function group(string $prefix): array
    {
        $values = [];

        foreach ($this->all() as $key => $value) {
            if (str_starts_with($key, "{$prefix}.")) {
                $values[substr($key, strlen($prefix) + 1)] = $value;
            }
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $values  keys without the prefix
     */
    public function putGroup(string $prefix, array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => "{$prefix}.{$key}"], ['value' => $value]);
        }

        $this->values = null;
    }

    /**
     * @return array<string, mixed>
     */
    private function all(): array
    {
        return $this->values ??= Setting::query()->pluck('value', 'key')->all();
    }
}
