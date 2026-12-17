<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\RelationManagers\AvgProcessorProcessingRecordRelationManager;
use App\Filament\RelationManagers\AvgResponsibleProcessingRecordRelationManager;
use App\Filament\RelationManagers\WpgProcessingRecordRelationManager;
use App\Filament\Resources\DepartmentResource\Pages\CreateDepartment;
use App\Filament\Resources\DepartmentResource\Pages\EditDepartment;
use App\Filament\Resources\DepartmentResource\Pages\ListDepartments;
use App\Filament\Resources\DepartmentResource\Pages\ViewDepartment;
use App\Models\Department;

use function __;

class DepartmentResource extends LookupListResource
{
    protected static ?string $model = Department::class;
    protected static ?int $navigationSort = 6;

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
            'index' => ListDepartments::route('/'),
            'create' => CreateDepartment::route('/create'),
            'edit' => EditDepartment::route('/{record}/edit'),
            'view' => ViewDepartment::route('/{record}'),
        ];
    }

    public static function getEmptyStateHeading(): string
    {
        return __('department.table_empty_heading');
    }

    public static function getModelLabel(): string
    {
        return __('department.model_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('department.model_plural');
    }
}
