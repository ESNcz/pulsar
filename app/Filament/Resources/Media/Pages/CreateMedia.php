<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use Awcodes\Curator\Resources\Media\Pages\CreateMedia as CuratorCreateMedia;

/**
 * Curator's create page with its actions in the sticky header.
 */
class CreateMedia extends CuratorCreateMedia
{
    use HasStickyActionBar;
}
