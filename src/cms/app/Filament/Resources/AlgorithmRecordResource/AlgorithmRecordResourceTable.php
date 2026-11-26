<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource;

use App\Filament\Tables\Actions\RecordRowActions;
use App\Filament\Tables\Columns\CreatedAtColumn;
use App\Filament\Tables\Columns\EntityNumber;
use App\Filament\Tables\Columns\SnapshotStatusColumn;
use App\Filament\Tables\Columns\UpdatedAtColumn;
use App\Filament\Tables\DocumentFilter;
use App\Filament\Tables\SnapshotStateFilter;
use App\Models\Algorithm\AlgorithmRecord;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

use function __;
use function implode;

class AlgorithmRecordResourceTable
{
    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->columns([
                EntityNumber::make()
                    ->label(__('algorithm_record.number')),
                TextColumn::make('name')
                    ->label(__('algorithm_record.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('algorithmStatus.name')
                    ->label(__('algorithm_record.status_column')),
                TextColumn::make('type')
                    ->label(__('algorithm_record.type'))
                    ->state(static fn (AlgorithmRecord $record): ?string => self::getTypeLabel($record)),
                TextColumn::make('impactful')
                    ->label(__('algorithm_record.step_impact'))
                    ->state(static fn (AlgorithmRecord $record): string => $record->isImpactful()
                        ? __('algorithm_record.impactful_yes')
                        : __('algorithm_record.impactful_no')),
                SnapshotStatusColumn::make(),
                CreatedAtColumn::make(),
                UpdatedAtColumn::make(),
            ])
            ->defaultSort('algorithm_records.updated_at', 'desc')
            ->emptyStateHeading(__('algorithm_record.table_empty_heading'))
            ->emptyStateDescription(null)
            ->recordActions([
                ...RecordRowActions::make(),
            ])
            ->filters([
                SnapshotStateFilter::make(),
                DocumentFilter::make(),
            ]);
    }

    private static function getTypeLabel(AlgorithmRecord $record): ?string
    {
        $types = [];
        if ($record->type_algorithm === true) {
            $types[] = (string) __('algorithm_record.type_algorithm');
        }
        if ($record->type_ai_system === true) {
            $types[] = (string) __('algorithm_record.type_ai_system');
        }

        return $types === [] ? null : implode(', ', $types);
    }
}
