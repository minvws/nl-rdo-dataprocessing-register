<?php

declare(strict_types=1);

namespace App\Filament\Resources\DataBreachRecord\Pages;

use App\Filament\Actions\ViewPageHeaderActions;
use App\Filament\Pages\ProcessingRecordViewRecord;
use App\Filament\Resources\DataBreachRecordResource;
use Filament\Actions\DeleteAction;

use function __;

class ViewDataBreachRecord extends ProcessingRecordViewRecord
{
    protected static string $resource = DataBreachRecordResource::class;

    protected function getHeaderActions(): array
    {
        return ViewPageHeaderActions::make([
            DeleteAction::make(),
        ], $this->getEditLabel());
    }

    protected function getEditLabel(): string
    {
        return __('data_breach_record.edit');
    }
}
