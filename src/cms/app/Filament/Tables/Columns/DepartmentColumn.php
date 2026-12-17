<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\TextColumn;

use function __;

class DepartmentColumn extends TextColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'department.name')
            ->label(__('department.model_singular'))
            ->sortable()
            ->toggleable(isToggledHiddenByDefault: true);
    }
}
