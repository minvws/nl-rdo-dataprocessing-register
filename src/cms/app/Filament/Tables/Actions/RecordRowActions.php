<?php

declare(strict_types=1);

namespace App\Filament\Tables\Actions;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;

class RecordRowActions
{
    /**
     * @return array<Action>
     */
    public static function make(): array
    {
        return [
            ViewAction::make()
                ->link()
                ->icon(null)
                ->extraAttributes(['class' => 'sr-only focus:not-sr-only', 'data-row-target' => 'true']),
            EditAction::make()
                ->link()
                ->color('gray')
                ->icon(null),
        ];
    }
}
