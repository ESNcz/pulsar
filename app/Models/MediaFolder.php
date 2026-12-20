<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * A media folder. Items reference it by name (curator.folder), so search and
 * the picker can match folder names without joins.
 *
 * @property int $id
 * @property string $name
 */
class MediaFolder extends Model
{
    use RecordsActivity;

    protected $fillable = ['name'];

    /**
     * All folder names, alphabetically.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return static::query()->orderBy('name')->pluck('name')->all();
    }

    public function rename(string $name): void
    {
        DB::transaction(function () use ($name): void {
            Media::query()->where('folder', $this->name)->update(['folder' => $name]);
            $this->update(['name' => $name]);
        });
    }

    /**
     * Deletes the folder; its items are kept, without a folder.
     */
    public function deleteKeepingItems(): void
    {
        DB::transaction(function (): void {
            Media::query()->where('folder', $this->name)->update(['folder' => null]);
            $this->delete();
        });
    }

    /**
     * Deletes the folder and its files (each through the model, so the files
     * leave the disk too).
     */
    public function deleteWithItems(): void
    {
        DB::transaction(function (): void {
            Media::query()->where('folder', $this->name)->get()->each->delete();
            $this->delete();
        });
    }
}
