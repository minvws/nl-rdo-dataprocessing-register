<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use function __;

class ProcessorsColumn extends BadgeListColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'processors.name')
            ->label(__('processor.model_plural'));
    }
}
