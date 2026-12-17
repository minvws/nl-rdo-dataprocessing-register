<?php

declare(strict_types=1);

namespace App\Filament\Resources\TagResource\Pages;

use App\Filament\Resources\Pages\Concerns\HasRelatedRecordsSection;
use App\Filament\Resources\Pages\Concerns\ShowsTrashedRecord;
use App\Filament\Resources\TagResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTag extends ViewRecord
{
    use HasRelatedRecordsSection;
    use ShowsTrashedRecord;

    protected static string $resource = TagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
