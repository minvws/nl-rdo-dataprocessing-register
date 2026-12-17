<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\TextColumn;

use function __;

class DataBreachCountColumn extends TextColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'data_breach_records_count')
            ->label(__('data_breach_record.model_plural'))
            ->counts('dataBreachRecords')
            ->sortable()
            ->toggleable(isToggledHiddenByDefault: true);
    }
}
