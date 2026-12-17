<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use function __;

class TagsColumn extends BadgeListColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'tags.name')
            ->label(__('tag.model_plural'));
    }
}
