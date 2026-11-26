<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use Filament\Tables\Filters\SelectFilter;

use function __;

class DocumentFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        $name ??= 'document';

        return parent::make($name)
            ->label(__('document.model_plural'))
            ->relationship('documents', 'name', UsedRelationshipOptions::getAsClosure('documents', $name))
            ->searchable()
            ->multiple();
    }
}
