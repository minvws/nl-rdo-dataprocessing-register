<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use Filament\Tables\Filters\SelectFilter;

use function __;

class SystemFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        $name ??= 'system';

        return parent::make($name)
            ->label(__('system.model_plural'))
            ->relationship('systems', 'description', UsedRelationshipOptions::getAsClosure('systems', $name))
            ->searchable()
            ->multiple();
    }
}
