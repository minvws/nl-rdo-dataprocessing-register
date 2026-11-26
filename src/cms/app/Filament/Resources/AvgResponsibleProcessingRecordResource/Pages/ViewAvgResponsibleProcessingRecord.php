<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages;

use App\Filament\Actions\DeleteProcessingRecordAction;
use App\Filament\Actions\GoToPublicPageAction;
use App\Filament\Actions\ViewPageHeaderActions;
use App\Filament\Pages\ProcessingRecordViewRecord;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource;
use App\Filament\Resources\Pages\Concerns\AuthorizesOnRecordOnly;

class ViewAvgResponsibleProcessingRecord extends ProcessingRecordViewRecord
{
    use AuthorizesOnRecordOnly;

    protected static string $resource = AvgResponsibleProcessingRecordResource::class;

    protected function getHeaderActions(): array
    {
        return ViewPageHeaderActions::makeWithSnapshotCreation([
            GoToPublicPageAction::make(),
            DeleteProcessingRecordAction::make(),
        ], $this->getEditLabel());
    }
}
