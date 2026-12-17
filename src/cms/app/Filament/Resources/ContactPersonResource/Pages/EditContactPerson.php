<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactPersonResource\Pages;

use App\Filament\Actions\CreateSnapshotAction;
use App\Filament\Resources\ContactPersonResource;
use App\Filament\Resources\Pages\Concerns\HasRelatedRecordsSection;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditContactPerson extends EditRecord
{
    use HasRelatedRecordsSection;

    protected static string $resource = ContactPersonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateSnapshotAction::makeWithChangesCheck($this->data, $this->savedDataHash),
            DeleteAction::make(),
        ];
    }
}
