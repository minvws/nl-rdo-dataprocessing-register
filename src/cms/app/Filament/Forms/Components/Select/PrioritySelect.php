<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components\Select;

use App\Enums\ProcessingRecordPriority;
use Filament\Forms\Components\Select;

use function __;

class PrioritySelect extends Select
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'priority')
            ->label(__('processing_record.priority'))
            ->options(ProcessingRecordPriority::class)
            ->enum(ProcessingRecordPriority::class);
    }
}
