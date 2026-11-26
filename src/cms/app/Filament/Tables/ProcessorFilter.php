<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use Filament\Tables\Filters\SelectFilter;

use function __;

class ProcessorFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        $name ??= 'processor';

        return parent::make($name)
            ->label(__('processor.model_plural'))
            ->relationship('processors', 'name', UsedRelationshipOptions::getAsClosure('processors', $name))
            ->searchable()
            ->multiple();
    }
}
