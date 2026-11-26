<?php

declare(strict_types=1);

namespace App\Filament\Infolists\Components;

use App\Facades\Snapshot as SnapshotFacade;
use App\Models\Snapshot;
use Filament\Infolists\Components\TextEntry;

use function __;

class SnapshotStateEntry extends TextEntry
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'state')
            ->label(__('snapshot.state'))
            ->badge()
            ->color(static function (Snapshot $record): string {
                return SnapshotFacade::getStatusBadge($record)['color'];
            })
            ->formatStateUsing(static function (Snapshot $record): string {
                return SnapshotFacade::getStatusBadge($record)['label'];
            });
    }
}
