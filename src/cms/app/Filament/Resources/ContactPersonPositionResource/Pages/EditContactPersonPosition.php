<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactPersonPositionResource\Pages;

use App\Filament\Resources\ContactPersonPositionResource;
use App\Filament\Resources\Pages\Concerns\HasRelatedRecordsSection;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditContactPersonPosition extends EditRecord
{
    use HasRelatedRecordsSection;

    protected static string $resource = ContactPersonPositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
