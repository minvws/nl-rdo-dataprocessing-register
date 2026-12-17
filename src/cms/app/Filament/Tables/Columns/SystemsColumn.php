<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use function __;

class SystemsColumn extends BadgeListColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'systems.description')
            ->label(__('system.model_plural'));
    }
}
