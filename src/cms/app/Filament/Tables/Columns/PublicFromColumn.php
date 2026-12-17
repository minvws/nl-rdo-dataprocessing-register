<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use App\Services\DateFormatService;
use Filament\Tables\Columns\TextColumn;

use function __;

class PublicFromColumn extends TextColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'public_from')
            ->label(__('general.public_from'))
            ->date(DateFormatService::FORMAT_DATE, DateFormatService::getDisplayTimezone())
            ->sortable()
            ->toggleable(isToggledHiddenByDefault: true);
    }
}
