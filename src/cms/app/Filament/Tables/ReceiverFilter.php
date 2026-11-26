<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use Filament\Tables\Filters\SelectFilter;

use function __;

class ReceiverFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        $name ??= 'receiver';

        return parent::make($name)
            ->label(__('receiver.model_plural'))
            ->relationship('receivers', 'description', UsedRelationshipOptions::getAsClosure('receivers', $name))
            ->searchable()
            ->multiple();
    }
}
