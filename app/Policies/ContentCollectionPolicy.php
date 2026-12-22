<?php

namespace App\Policies;

use App\Models\ContentCollection;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The admin may do everything with collections, except delete one that still has entries.
 */
class ContentCollectionPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return true;
    }

    public function view(Authenticatable $user, ContentCollection $collection): bool
    {
        return true;
    }

    public function create(Authenticatable $user): bool
    {
        return true;
    }

    public function update(Authenticatable $user, ContentCollection $collection): bool
    {
        return true;
    }

    public function delete(Authenticatable $user, ContentCollection $collection): bool
    {
        return ! $collection->entries()->exists();
    }
}
