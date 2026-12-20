<?php

namespace App\Updates;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\File;

/**
 * The log of one update run: storage/logs/updates/<time>-<from>-to-<to>.log, shown in Settings → Updates.
 */
final class UpdateLog
{
    public const DIRECTORY = 'logs/updates';

    private readonly string $path;

    /**
     * @param  (Closure(string): void)|null  $echo  Also print each line (console runs).
     */
    public function __construct(string $from, string $to, private readonly ?Closure $echo = null)
    {
        $name = CarbonImmutable::now()->format('Y-m-d-His').'-'.$from.'-to-'.$to.'.log';
        $this->path = storage_path(self::DIRECTORY.'/'.$name);

        File::ensureDirectoryExists(dirname($this->path));
    }

    public function name(): string
    {
        return basename($this->path);
    }

    public function line(string $message): void
    {
        File::append($this->path, '['.CarbonImmutable::now()->format('Y-m-d H:i:s').'] '.$message.PHP_EOL);

        if ($this->echo !== null) {
            ($this->echo)($message);
        }
    }

    public function step(string $title): void
    {
        $this->line('▶ '.$title);
    }

    /**
     * Full path of a log by its file name, or null for anything that is not an update log.
     */
    public static function find(string $name): ?string
    {
        if (preg_match('/^[\w.-]+\.log$/', $name) !== 1) {
            return null;
        }

        $path = storage_path(self::DIRECTORY.'/'.$name);

        return is_file($path) ? $path : null;
    }
}
