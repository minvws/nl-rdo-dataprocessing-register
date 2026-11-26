<?php

declare(strict_types=1);

namespace App\Filament\Resources\WpgProcessingRecordResource\Pages;

use App\Filament\Pages\ProcessingRecordViewRecord;
use App\Filament\Resources\Pages\Concerns\AuthorizesOnRecordOnly;
use App\Filament\Resources\WpgProcessingRecordResource;

class ViewWpgProcessingRecord extends ProcessingRecordViewRecord
{
    use AuthorizesOnRecordOnly;

    protected static string $resource = WpgProcessingRecordResource::class;
}
