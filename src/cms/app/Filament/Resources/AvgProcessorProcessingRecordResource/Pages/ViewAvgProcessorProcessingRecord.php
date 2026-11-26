<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgProcessorProcessingRecordResource\Pages;

use App\Filament\Pages\ProcessingRecordViewRecord;
use App\Filament\Resources\AvgProcessorProcessingRecordResource;
use App\Filament\Resources\Pages\Concerns\AuthorizesOnRecordOnly;

class ViewAvgProcessorProcessingRecord extends ProcessingRecordViewRecord
{
    use AuthorizesOnRecordOnly;

    protected static string $resource = AvgProcessorProcessingRecordResource::class;
}
