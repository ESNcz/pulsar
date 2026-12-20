<?php

namespace App\Policies;

use App\Models\Page;
use App\Support\Navigation\Homepage;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The admin may do everything with pages, except delete the homepage (choose another one first).
 */
class PagePolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return true;
    }

    public function view(Authenticatable $user, Page $page): bool
    {
        return true;
    }

    public function create(Authenticatable $user): bool
    {
        return true;
    }

    public function update(Authenticatable $user, Page $page): bool
    {
        return true;
    }

    public function delete(Authenticatable $user, Page $page): bool
    {
        return ! Homepage::current()->is($page);
    }

    public function deleteAny(Authenticatable $user): bool
    {
        return true;
    }
}
