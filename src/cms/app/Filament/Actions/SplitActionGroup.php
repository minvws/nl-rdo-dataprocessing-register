<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;

use function __;

class SplitActionGroup
{
    /**
     * @param array<Action> $menuActions
     */
    public static function make(Action $primaryAction, array $menuActions): ActionGroup
    {
        return ActionGroup::make([
            $primaryAction,
            ActionGroup::make($menuActions)
                ->label(__('general.more_actions'))
                ->icon('heroicon-m-ellipsis-vertical')
                ->color('gray')
                ->dropdownPlacement('bottom-end')
                ->hiddenLabel()
                ->button(),
        ])->buttonGroup();
    }
}
