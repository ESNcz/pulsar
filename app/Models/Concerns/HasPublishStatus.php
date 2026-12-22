<?php

namespace App\Models\Concerns;

use App\Enums\PageStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Draft or published (the "status" column): drafts are hidden from visitors; a logged-in admin sees them as a
 * preview (App\Http\Controllers\Concerns\ShowsDrafts). Used by pages and collection entries.
 *
 * @property PageStatus $status
 */
trait HasPublishStatus
{
    public function initializeHasPublishStatus(): void
    {
        $this->mergeCasts(['status' => PageStatus::class]);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PageStatus::Published);
    }

    public function isPublished(): bool
    {
        return $this->status === PageStatus::Published;
    }

    /**
     * "View page" when published, "Preview" for a draft (only logged-in admins see drafts).
     */
    public function viewLabel(): string
    {
        return $this->isPublished() ? 'View page' : 'Preview';
    }
}
