<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Actions\CloneAction;
use App\Filament\Actions\CreateSnapshotAction;
use App\Filament\Actions\DeleteProcessingRecordAction;
use App\Filament\Actions\SplitActionGroup;
use App\Filament\Resources\Pages\Concerns\HasProcessingRecordLayout;
use App\Models\Contracts\SnapshotSource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

use function __;

class ProcessingRecordEditRecord extends EditRecord
{
    use HasProcessingRecordLayout;

    public function getBreadcrumbs(): array
    {
        return [
            $this->getResourceUrl('view') => __('general.back_to_view'),
        ];
    }

    /**
     * @return array<Action | ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateSnapshotAction::makeWithChangesCheck($this->data, $this->savedDataHash)
                ->color('gray')
                ->icon('heroicon-o-clipboard-document-check')
                ->hidden(!$this->getRecord() instanceof SnapshotSource),
            SplitActionGroup::make($this->getSaveFormAction()->formId('form'), $this->getMenuActions()),
        ];
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * @return array<Action>
     */
    protected function getSecondaryActions(): array
    {
        return [
            CloneAction::make(),
        ];
    }

    /**
     * @return array<Action>
     */
    private function getMenuActions(): array
    {
        return [
            ...$this->getSecondaryActions(),
            $this->getRecord() instanceof SnapshotSource ? DeleteProcessingRecordAction::make() : DeleteAction::make(),
        ];
    }
}
