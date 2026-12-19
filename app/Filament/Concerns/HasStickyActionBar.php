<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Create/edit pages: all actions in the page header, which stays visible
 * below the top bar while scrolling (see resources/css/filament/admin/theme.css):
 * Save (or Create), Cancel and a "More" menu (view, delete, …). The buttons
 * under the form are removed.
 */
trait HasStickyActionBar
{
    /**
     * Extra actions for the "More" menu.
     *
     * @return array<Action|ActionGroup>
     */
    protected function getMoreActions(): array
    {
        return [];
    }

    /**
     * @return array<Action|ActionGroup>
     */
    public function getHeaderActions(): array
    {
        $more = $this->getMoreActions();

        return [
            ...$this->getPrimaryActions(),
            $this->getCancelFormAction(),
            ...($more === [] ? [] : [
                ActionGroup::make($more)
                    ->label('More')
                    ->icon(Heroicon::EllipsisVertical)
                    ->color('gray')
                    ->button(),
            ]),
        ];
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * @return list<Action>
     */
    private function getPrimaryActions(): array
    {
        if ($this instanceof CreateRecord) {
            return [
                $this->getCreateFormAction()->formId('form'),
                ...($this->canCreateAnother() ? [$this->getCreateAnotherFormAction()] : []),
            ];
        }

        return [$this->getSaveFormAction()->formId('form')];
    }
}
