<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Models\Contracts\SnapshotSource;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

use function __;

class ViewLatestSnapshotAction extends Action
{
    public static function make(?string $name = 'view_latest_snapshot'): static
    {
        return parent::make($name)
            ->label(__('snapshot.view_latest'))
            ->color('gray')
            ->url(static function (Model $record): ?string {
                $snapshot = $record instanceof SnapshotSource ? $record->getLatestSnapshot() : null;

                return $snapshot === null ? null : ViewSnapshot::getUrl(['record' => $snapshot]);
            })
            ->visible(self::hasLatestSnapshot(...));
    }

    public static function hasLatestSnapshot(Model $record): bool
    {
        return $record instanceof SnapshotSource && $record->getLatestSnapshot() !== null;
    }
}
