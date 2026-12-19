<?php

namespace App\Livewire;

use Awcodes\Curator\Components\Modals\CuratorPanel as BaseCuratorPanel;

/**
 * Curator's media picker; its search also matches the folder name, so typing
 * "Partners" lists everything in that folder.
 */
class CuratorPanel extends BaseCuratorPanel
{
    protected const SEARCH_COLUMNS = ['name', 'title', 'alt', 'caption', 'description', 'folder'];
}
