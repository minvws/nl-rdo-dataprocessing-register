<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use App\Enums\Authorization\Permission;
use App\Facades\Authorization;
use App\Filament\Resources\SnapshotResource;
use App\Filament\Resources\SnapshotResource\SnapshotResourceTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SnapshotsRelationManager extends RelationManager
{
    protected static string $languageFile = 'snapshot';
    protected static string $relationship = 'snapshots';
    protected static string $resource = SnapshotResource::class;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return parent::canViewForRecord($ownerRecord, $pageClass)
            || Authorization::hasPermission(Permission::SNAPSHOT_APPROVAL_UPDATE_PERSONAL);
    }

    public function table(Table $table): Table
    {
        return SnapshotResourceTable::table($table)
            ->paginated([20, 50, 100])
            ->defaultPaginationPageOption(20);
    }
}
