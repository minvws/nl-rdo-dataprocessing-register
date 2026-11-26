<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource\Pages;

use App\Filament\Pages\ProcessingRecordEditRecord;
use App\Filament\Resources\AlgorithmRecordResource;
use App\Filament\Resources\Pages\Concerns\HasDraftAutosave;

class EditAlgorithmRecord extends ProcessingRecordEditRecord
{
    use HasDraftAutosave;

    protected static string $resource = AlgorithmRecordResource::class;
}
