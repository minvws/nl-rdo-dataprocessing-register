<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgProcessorProcessingRecordResource\Pages;

use App\Filament\Pages\ProcessingRecordEditRecord;
use App\Filament\Resources\AvgProcessorProcessingRecordResource;
use App\Filament\Resources\Pages\Concerns\HasDraftAutosave;

class EditAvgProcessorProcessingRecord extends ProcessingRecordEditRecord
{
    use HasDraftAutosave;

    protected static string $resource = AvgProcessorProcessingRecordResource::class;
}
