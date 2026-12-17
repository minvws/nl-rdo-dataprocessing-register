<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessorResource\Pages;

use App\Filament\Actions\ViewPageHeaderActions;
use App\Filament\Resources\Pages\Concerns\AuthorizesOnRecordOnly;
use App\Filament\Resources\Pages\Concerns\HasRelatedRecordsSection;
use App\Filament\Resources\Pages\Concerns\ShowsTrashedRecord;
use App\Filament\Resources\ProcessorResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewProcessor extends ViewRecord
{
    use AuthorizesOnRecordOnly;
    use HasRelatedRecordsSection;
    use ShowsTrashedRecord;

    protected static string $resource = ProcessorResource::class;

    protected function getHeaderActions(): array
    {
        return ViewPageHeaderActions::makeWithSnapshotCreation([
            DeleteAction::make(),
        ]);
    }
}
