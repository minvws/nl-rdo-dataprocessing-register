<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\RegisterLayout;
use App\Facades\Authentication;
use App\Filament\Actions\ViewPageHeaderActions;
use App\Filament\Resources\Pages\Concerns\HasProcessingRecordLayout;
use App\Filament\Resources\Pages\Concerns\ShowsTrashedRecord;
use App\Filament\Widgets\FgRemarksWidget;
use App\Models\Contracts\SnapshotSource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

use function __;

class ProcessingRecordViewRecord extends ViewRecord
{
    use HasProcessingRecordLayout;
    use ShowsTrashedRecord;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (Authentication::user()->register_layout === RegisterLayout::STEPS) {
            $this->fillForm();
        }
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->disabled(false);
    }

    public function content(Schema $schema): Schema
    {
        $record = $this->getRecord();
        $snapshots = $record instanceof SnapshotSource
            ? $record->snapshots()->get()->sortByDesc('version')
            : new Collection();

        return $schema
            ->components([
                Grid::make(['default' => 1, 'xl' => 4])
                    ->schema([
                        $this->getInfolistContentComponent()
                            ->columnSpan(['xl' => 3]),
                        Group::make([
                            Section::make(__('snapshot.model_plural'))
                                ->schema([
                                    View::make('filament.pages.snapshot_versions')
                                        ->viewData(['snapshots' => $snapshots]),
                                ])
                                ->compact()
                                ->visible($snapshots->isNotEmpty()),
                            Livewire::make(FgRemarksWidget::class, ['record' => $record])
                                ->key('fg-remarks')
                                ->visible(FgRemarksWidget::canView()),
                        ]),
                    ]),
                $this->getRelationManagersContentComponent(),
            ]);
    }

    protected function showsEditBlocks(): bool
    {
        return false;
    }

    protected function getHeaderActions(): array
    {
        return ViewPageHeaderActions::makeWithSnapshotCreation([
            DeleteAction::make(),
        ], $this->getEditLabel());
    }

    protected function getEditLabel(): string
    {
        return __('general.edit_processing_record');
    }
}
