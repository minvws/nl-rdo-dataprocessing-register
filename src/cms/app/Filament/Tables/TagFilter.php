<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use Filament\Tables\Filters\SelectFilter;

use function __;

class TagFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        $name ??= 'tag';

        return parent::make($name)
            ->label(__('tag.model_plural'))
            ->relationship('tags', 'name', UsedRelationshipOptions::getAsClosure('tags', $name))
            ->searchable()
            ->multiple();
    }
}
