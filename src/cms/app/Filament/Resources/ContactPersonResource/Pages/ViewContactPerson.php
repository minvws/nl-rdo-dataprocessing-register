<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactPersonResource\Pages;

use App\Filament\Actions\ViewPageHeaderActions;
use App\Filament\Resources\ContactPersonResource;
use App\Filament\Resources\Pages\Concerns\AuthorizesOnRecordOnly;
use App\Filament\Resources\Pages\Concerns\HasRelatedRecordsSection;
use App\Filament\Resources\Pages\Concerns\ShowsTrashedRecord;
use Filament\Resources\Pages\ViewRecord;

class ViewContactPerson extends ViewRecord
{
    use AuthorizesOnRecordOnly;
    use HasRelatedRecordsSection;
    use ShowsTrashedRecord;

    protected static string $resource = ContactPersonResource::class;

    protected function getHeaderActions(): array
    {
        return ViewPageHeaderActions::make();
    }
}
