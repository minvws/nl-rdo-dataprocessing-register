<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Concerns;

use App\Filament\RelationManagers\RelationManager;
use App\Filament\RelationManagers\SnapshotsRelationManager;
use App\Filament\Widgets\FgRemarksWidget;
use App\Models\Contracts\EntityNumerable;
use Filament\Resources\RelationManagers\RelationManagerConfiguration;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Webmozart\Assert\Assert;

use function __;
use function implode;
use function sprintf;

trait HasProcessingRecordLayout
{
    final public function getTitle(): string
    {
        $record = $this->getRecord();
        Assert::implementsInterface($record, EntityNumerable::class);
        $name = $record->getAttribute('name');
        Assert::string($name);

        return sprintf('%s (%s)', $name, $record->getNumber());
    }

    final public function getRelationManagersContentComponent(): Component
    {
        $ownerRecord = $this->getRecord();
        $snapshotTables = [];
        $relatedTables = [];
        $emptyTitles = [];
        $relatedRecordsCount = 0;

        foreach ($this->getCachedRelationManagers() as $manager) {
            $properties = [];
            if ($manager instanceof RelationManagerConfiguration) {
                $properties = $manager->getProperties();
                $manager = $manager->relationManager;
            }
            Assert::string($manager);
            Assert::subclassOf($manager, RelationManager::class);

            $recordsCount = (int) $manager::getBadge($ownerRecord, static::class);

            if ($recordsCount === 0) {
                $emptyTitles[] = $manager::getTitle($ownerRecord, static::class);
                continue;
            }

            $table = Livewire::make($manager, [
                ...$this->getRelationManagerLivewireData(),
                ...$manager::getDefaultProperties(),
                ...$properties,
            ])->key($manager);

            if ($manager === SnapshotsRelationManager::class) {
                if ($this->showsEditBlocks()) {
                    $snapshotTables[] = $table;
                }

                continue;
            }

            $relatedTables[] = $table;
            $relatedRecordsCount += $recordsCount;
        }

        if ($emptyTitles !== []) {
            $relatedTables[] = Callout::make(__('general.no_related_records', ['titles' => implode(', ', $emptyTitles)]))
                ->info();
        }

        return Group::make([
            Livewire::make(FgRemarksWidget::class, ['record' => $ownerRecord])
                ->key('fg-remarks')
                ->visible(FgRemarksWidget::canView() && $this->showsEditBlocks()),
            ...$snapshotTables,
            Section::make(new HtmlString(Blade::render(
                '{{ $title }} <x-filament::badge color="gray" class="ms-1 inline-flex align-middle">{{ $count }}</x-filament::badge>',
                ['title' => __('general.related_records'), 'count' => $relatedRecordsCount],
            )))
                ->extraAttributes(['class' => 'register-related-records'])
                ->collapsible()
                ->collapsed()
                ->schema($relatedTables)
                ->visible($relatedTables !== []),
        ]);
    }

    final protected function showsEditBlocks(): bool
    {
        return true;
    }
}
