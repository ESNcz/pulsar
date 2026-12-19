<?php

namespace App\Support;

use RuntimeException;

/**
 * Updates keys in a `.env` file, keeping every other line untouched.
 */
final class EnvFile
{
    public function __construct(private readonly string $path) {}

    /**
     * Set the given keys, replacing existing lines or appending new ones.
     *
     * @param  array<string, string|bool|int|null>  $values
     */
    public function set(array $values): void
    {
        $contents = is_file($this->path) ? (string) file_get_contents($this->path) : '';

        foreach ($values as $key => $value) {
            $line = $key.'='.self::format($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

            if (preg_match($pattern, $contents) === 1) {
                $contents = (string) preg_replace_callback($pattern, fn (): string => $line, $contents, 1);

                continue;
            }

            $contents = rtrim($contents, "\n").($contents === '' ? '' : "\n").$line."\n";
        }

        if (file_put_contents($this->path, $contents, LOCK_EX) === false) {
            throw new RuntimeException("Cannot write {$this->path}. Check file permissions.");
        }
    }

    /**
     * Format a value so the dotenv parser reads back exactly the same string.
     */
    public static function format(string|bool|int|null $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        $value = (string) $value;

        if (preg_match('/^[A-Za-z0-9_.:\/@+-]+$/', $value) === 1) {
            return $value;
        }

        // Single quotes are fully literal (no escapes, no "$" interpolation),
        // but cannot contain a single quote – fall back to escaped double quotes.
        if (! str_contains($value, "'")) {
            return "'".$value."'";
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
    }
}
