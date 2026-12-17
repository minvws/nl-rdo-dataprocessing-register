<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\RelationManagers\AvgProcessorProcessingRecordRelationManager;
use App\Filament\RelationManagers\AvgResponsibleProcessingRecordRelationManager;
use App\Filament\RelationManagers\WpgProcessingRecordRelationManager;
use App\Filament\Resources\DomainResource\Pages\CreateDomain;
use App\Filament\Resources\DomainResource\Pages\EditDomain;
use App\Filament\Resources\DomainResource\Pages\ListDomains;
use App\Filament\Resources\DomainResource\Pages\ViewDomain;
use App\Models\Domain;

use function __;

class DomainResource extends LookupListResource
{
    protected static ?string $model = Domain::class;
    protected static ?int $navigationSort = 5;

    public static function getRelations(): array
    {
        return [
            AvgResponsibleProcessingRecordRelationManager::class,
            AvgProcessorProcessingRecordRelationManager::class,
            WpgProcessingRecordRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDomains::route('/'),
            'create' => CreateDomain::route('/create'),
            'edit' => EditDomain::route('/{record}/edit'),
            'view' => ViewDomain::route('/{record}'),
        ];
    }

    public static function getEmptyStateHeading(): string
    {
        return __('domain.table_empty_heading');
    }

    public static function getModelLabel(): string
    {
        return __('domain.model_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('domain.model_plural');
    }
}
