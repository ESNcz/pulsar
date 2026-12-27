<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Awcodes\Curator\Models\Media as CuratorMedia;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Curator media with a logical folder (sorting only – files stay where they are,
 * so moving an item never changes its URL) and a focus point.
 *
 * @property string|null $focus_point "x,y" in percent from the top left; null = the middle
 */
class Media extends CuratorMedia
{
    use RecordsActivity;

    public const int FOLDER_MAX_LENGTH = 100;

    /**
     * Another picture has its important spot elsewhere.
     */
    protected static function booted(): void
    {
        static::updating(function (self $media): void {
            if ($media->isDirty(['size', 'width', 'height']) && ! $media->isDirty('focus_point')) {
                $media->focus_point = null;
            }
        });
    }

    /**
     * The spot that stays visible where a page cuts the photo to a shape, as CSS object-position, e.g. "50% 20%".
     */
    public function objectPosition(): string
    {
        return preg_match('/^(\d{1,3}),(\d{1,3})$/', (string) $this->focus_point, $point) === 1
            ? min(100, (int) $point[1]).'% '.min(100, (int) $point[2]).'%'
            : '50% 50%';
    }

    /**
     * Only what an editor changes – not file details Curator and the optimizer fill in.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'title', 'alt', 'description', 'caption', 'folder', 'focus_point'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        $this->mergeFillable(['folder', 'focus_point']);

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
