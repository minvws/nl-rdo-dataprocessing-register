<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use App\Enums\ProcessingRecordPriority;
use Filament\Tables\Filters\SelectFilter;

use function __;

class PriorityFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'priority')
            ->label(__('processing_record.priority'))
            ->options(ProcessingRecordPriority::class)
            ->multiple();
    }
}
