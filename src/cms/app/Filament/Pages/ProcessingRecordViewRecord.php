<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\RegisterLayout;
use App\Facades\Authentication;
use App\Filament\Actions\ViewPageHeaderActions;
use App\Filament\Resources\Pages\Concerns\HasProcessingRecordLayout;
use App\Filament\Widgets\FgRemarksWidget;
use App\Models\Contracts\SnapshotSource;
use App\Models\FgRemark;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

use function __;
use function blank;
use function e;
use function nl2br;
use function sprintf;

class ProcessingRecordViewRecord extends ViewRecord
{
    use HasProcessingRecordLayout;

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
        $fgRemark = $record->getAttribute('fgRemark');
        $fgRemarkBody = $fgRemark instanceof FgRemark ? $fgRemark->body : '';
        $fgRemarkText = new HtmlString(blank($fgRemarkBody)
            ? sprintf('<em>%s</em>', e(__('general.fg_remarks_empty')))
            : nl2br(e($fgRemarkBody)));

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
                            Section::make(__('general.fg_remarks'))
                                ->description(__('general.fg_remarks_visibility'))
                                ->schema([
                                    Text::make($fgRemarkText)
                                        ->color(blank($fgRemarkBody) ? 'gray' : null),
                                ])
                                ->compact()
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
