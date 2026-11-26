<?php

declare(strict_types=1);

namespace App\Filament\Resources\DataBreachRecord\Pages;

use App\Filament\Pages\ProcessingRecordEditRecord;
use App\Filament\Resources\DataBreachRecordResource;
use App\Filament\Resources\Pages\Concerns\HasDraftAutosave;
use App\Models\DataBreachRecord;
use App\Services\Notification\DataBreachNotificationService;
use Illuminate\Support\Facades\App;
use Webmozart\Assert\Assert;

class EditDataBreachRecord extends ProcessingRecordEditRecord
{
    use HasDraftAutosave;

    protected static string $resource = DataBreachRecordResource::class;

    protected function getSecondaryActions(): array
    {
        return [];
    }

    protected function beforeSave(): void
    {
        Assert::isArray($this->data);
        Assert::keyExists($this->data, 'ap_reported');

        if ($this->data['ap_reported'] === false) {
            return;
        }

        $dataBreachRecord = $this->record;
        Assert::isInstanceOf($dataBreachRecord, DataBreachRecord::class);

        if ($dataBreachRecord->ap_reported === true) {
            return;
        }

        /** @var DataBreachNotificationService $dataBreachNotificationService */
        $dataBreachNotificationService = App::get(DataBreachNotificationService::class);
        $dataBreachNotificationService->sendNotifications($dataBreachRecord);
    }
}
