<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components\Repeater;

use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;

use function __;
use function is_string;

class ConfirmRepeaterItemDelete
{
    public static function configure(Action $action): Action
    {
        return $action
            ->requiresConfirmation()
            ->modalHeading(static function (array $arguments, Repeater $component): string {
                $item = $arguments['item'] ?? null;
                $itemLabel = is_string($item) ? $component->getItemLabel($item) : null;

                return __('general.repeater_delete_confirm_heading', [
                    'item' => is_string($itemLabel) && $itemLabel !== '' ? $itemLabel : __('general.repeater_item'),
                ]);
            })
            ->modalDescription(__('general.repeater_delete_confirm_description'))
            ->modalSubmitActionLabel(__('general.delete'));
    }
}
