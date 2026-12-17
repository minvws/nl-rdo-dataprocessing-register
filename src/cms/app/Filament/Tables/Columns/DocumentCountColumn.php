<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\TextColumn;

use function __;

class DocumentCountColumn extends TextColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'documents_count')
            ->label(__('document.model_plural'))
            ->counts('documents')
            ->sortable()
            ->toggleable(isToggledHiddenByDefault: true);
    }
}
