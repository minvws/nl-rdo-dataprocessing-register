<?php

declare(strict_types=1);

namespace App\Filament\Resources\WpgProcessingRecordResource\Pages;

use App\Filament\Pages\ProcessingRecordEditRecord;
use App\Filament\Resources\Pages\Concerns\HasDraftAutosave;
use App\Filament\Resources\WpgProcessingRecordResource;

class EditWpgProcessingRecord extends ProcessingRecordEditRecord
{
    use HasDraftAutosave;

    protected static string $resource = WpgProcessingRecordResource::class;
}
