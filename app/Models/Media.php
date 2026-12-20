<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Awcodes\Curator\Models\Media as CuratorMedia;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Curator media with a logical folder (sorting only – files stay where they are,
 * so moving an item never changes its URL).
 */
class Media extends CuratorMedia
{
    use RecordsActivity;

    public const int FOLDER_MAX_LENGTH = 100;

    /**
     * Only what an editor changes – not file details Curator and the optimizer fill in.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'title', 'alt', 'description', 'caption', 'folder'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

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
