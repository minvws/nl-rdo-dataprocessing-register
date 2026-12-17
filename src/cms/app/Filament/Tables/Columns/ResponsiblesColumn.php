<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use function __;

class ResponsiblesColumn extends BadgeListColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'responsibles.name')
            ->label(__('responsible.model_plural'));
    }
}
