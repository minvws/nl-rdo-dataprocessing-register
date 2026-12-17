<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Concerns;

use App\Filament\Widgets\FgRemarksWidget;
use App\Models\Contracts\EntityNumerable;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Livewire;
use Webmozart\Assert\Assert;

use function sprintf;

trait HasProcessingRecordLayout
{
    use HasRelatedRecordsSection;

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
        return Group::make([
            Livewire::make(FgRemarksWidget::class, ['record' => $this->getRecord()])
                ->key('fg-remarks')
                ->visible(FgRemarksWidget::canView() && $this->showsEditBlocks()),
            ...$this->getRelatedRecordsComponents($this->showsEditBlocks()),
        ]);
    }

    final protected function showsEditBlocks(): bool
    {
        return true;
    }
}
