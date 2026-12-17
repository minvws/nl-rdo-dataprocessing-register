<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgResponsibleProcessingRecordResource;

use App\Filament\Tables\Actions\GoToStaticWebsiteAction;
use App\Filament\Tables\Actions\RecordRowActions;
use App\Filament\Tables\Columns\CreatedAtColumn;
use App\Filament\Tables\Columns\DataBreachCountColumn;
use App\Filament\Tables\Columns\DepartmentColumn;
use App\Filament\Tables\Columns\DocumentCountColumn;
use App\Filament\Tables\Columns\DomainColumn;
use App\Filament\Tables\Columns\EntityNumber;
use App\Filament\Tables\Columns\ExpiringDateColumn;
use App\Filament\Tables\Columns\IconColumn;
use App\Filament\Tables\Columns\ImportNumberColumn;
use App\Filament\Tables\Columns\ProcessorsColumn;
use App\Filament\Tables\Columns\PublicFromColumn;
use App\Filament\Tables\Columns\ResponsiblesColumn;
use App\Filament\Tables\Columns\SnapshotStatusColumn;
use App\Filament\Tables\Columns\SystemsColumn;
use App\Filament\Tables\Columns\TagsColumn;
use App\Filament\Tables\Columns\UpdatedAtColumn;
use App\Filament\Tables\ContactPersonFilter;
use App\Filament\Tables\DepartmentFilter;
use App\Filament\Tables\DocumentFilter;
use App\Filament\Tables\DomainFilter;
use App\Filament\Tables\PriorityFilter;
use App\Filament\Tables\ProcessorFilter;
use App\Filament\Tables\ReceiverFilter;
use App\Filament\Tables\ResponsibleFilter;
use App\Filament\Tables\SnapshotStateFilter;
use App\Filament\Tables\SystemFilter;
use App\Filament\Tables\TagFilter;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

use function __;

class AvgResponsibleProcessingRecordResourceTable
{
    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->columns([
                EntityNumber::make(),
                TextColumn::make('name')
                    ->label(__('processing_record.name'))
                    ->sortable()
                    ->searchable(),
                SnapshotStatusColumn::make(),
                ExpiringDateColumn::make('review_at')
                    ->label(__('general.review_at')),
                TextColumn::make('priority')
                    ->label(__('processing_record.priority')),
                DomainColumn::make(),
                DepartmentColumn::make(),
                IconColumn::make('geb_dpia_executed')
                    ->label(__('avg_responsible_processing_record.geb_dpia_executed'))
                    ->boolean()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                DocumentCountColumn::make(),
                SystemsColumn::make(),
                TagsColumn::make(),
                ResponsiblesColumn::make(),
                ProcessorsColumn::make(),
                TextColumn::make('avgResponsibleProcessingRecordService.name')
                    ->label(__('avg_responsible_processing_record_service.model_singular'))
                    ->toggleable(isToggledHiddenByDefault: true),
                DataBreachCountColumn::make(),
                IconColumn::make('outside_eu')
                    ->label(__('avg_responsible_processing_record.outside_eu'))
                    ->boolean()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('decision_making')
                    ->label(__('avg_responsible_processing_record.decision_making'))
                    ->boolean()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                PublicFromColumn::make(),
                ImportNumberColumn::make(),
                CreatedAtColumn::make(),
                UpdatedAtColumn::make(),
            ])
            ->defaultSort('avg_responsible_processing_records.updated_at', 'desc')
            ->emptyStateHeading(__('avg_responsible_processing_record.table_empty_heading'))
            ->emptyStateDescription(null)
            ->recordActions([
                GoToStaticWebsiteAction::make(),
                ...RecordRowActions::make(),
            ])
            ->filters([
                SnapshotStateFilter::make(),
                TagFilter::make(),
                DomainFilter::make(),
                DepartmentFilter::make(),
                PriorityFilter::make(),
                TernaryFilter::make('geb_dpia_executed')
                    ->label(__('avg_responsible_processing_record.geb_dpia_executed')),
                TernaryFilter::make('outside_eu')
                    ->label(__('avg_responsible_processing_record.outside_eu')),
                ResponsibleFilter::make(),
                ProcessorFilter::make(),
                ReceiverFilter::make(),
                SystemFilter::make(),
                ContactPersonFilter::make(),
                DocumentFilter::make(),
            ]);
    }
}
