<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Models\Contracts\SnapshotSource;
use Filament\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Model;
use Webmozart\Assert\Assert;

use function __;

class DeleteProcessingRecordAction extends DeleteAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->modalHeading(static function (Model $record): string {
                Assert::isInstanceOf($record, SnapshotSource::class);

                return __('general.delete_processing_record_confirm_heading', ['name' => $record->getDisplayName()]);
            })
            ->modalDescription(__('general.delete_processing_record_confirm_description'));
    }
}
