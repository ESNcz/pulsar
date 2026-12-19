<?php

namespace App\Models;

use Awcodes\Curator\Models\Media as CuratorMedia;

/**
 * Curator media with a logical folder (sorting only – files stay where they are,
 * so moving an item never changes its URL).
 */
class Media extends CuratorMedia
{
    public const int FOLDER_MAX_LENGTH = 100;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        $this->mergeFillable(['folder']);

        parent::__construct($attributes);
    }

    /**
     * All folder names (including empty folders), alphabetically.
     *
     * @return list<string>
     */
    public static function folders(): array
    {
        return MediaFolder::names();
    }

    /**
     * Trimmed folder name, or null for "no folder".
     */
    public static function normalizeFolder(?string $folder): ?string
    {
        $folder = trim((string) preg_replace('/\s+/', ' ', (string) $folder));

        return $folder === '' ? null : mb_substr($folder, 0, self::FOLDER_MAX_LENGTH);
    }
}
