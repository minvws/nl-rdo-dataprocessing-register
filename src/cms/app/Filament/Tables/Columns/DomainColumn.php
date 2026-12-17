<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\TextColumn;

use function __;

class DomainColumn extends TextColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'domain.name')
            ->label(__('domain.model_singular'))
            ->sortable()
            ->toggleable(isToggledHiddenByDefault: true);
    }
}
