<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use Filament\Tables\Filters\SelectFilter;

use function __;

class ResponsibleFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        $name ??= 'responsible';

        return parent::make($name)
            ->label(__('responsible.model_plural'))
            ->relationship('responsibles', 'name', UsedRelationshipOptions::getAsClosure('responsibles', $name))
            ->searchable()
            ->multiple();
    }
}
