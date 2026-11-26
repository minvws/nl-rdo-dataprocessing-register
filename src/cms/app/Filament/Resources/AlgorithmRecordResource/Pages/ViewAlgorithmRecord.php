<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource\Pages;

use App\Filament\Pages\ProcessingRecordViewRecord;
use App\Filament\Resources\AlgorithmRecordResource;
use App\Filament\Resources\Pages\Concerns\AuthorizesOnRecordOnly;

use function __;

class ViewAlgorithmRecord extends ProcessingRecordViewRecord
{
    use AuthorizesOnRecordOnly;

    protected static string $resource = AlgorithmRecordResource::class;

    protected function getEditLabel(): string
    {
        return __('algorithm_record.edit');
    }
}
