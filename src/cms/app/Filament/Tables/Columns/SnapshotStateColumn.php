<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use App\Facades\Snapshot as SnapshotFacade;
use App\Models\Snapshot;
use App\Models\States\SnapshotState;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

use function __;
use function sprintf;

class SnapshotStateColumn extends TextColumn
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'state')
            ->label(__('snapshot.state'))
            ->badge()
            ->sortable()
            ->alignCenter()
            ->color(static function (SnapshotState $state, Model $record): string {
                return $record instanceof Snapshot
                    ? SnapshotFacade::getStatusBadge($record)['color']
                    : $state::$color->value;
            })
            ->formatStateUsing(static function (string $state, Model $record): string {
                return $record instanceof Snapshot
                    ? SnapshotFacade::getStatusBadge($record)['label']
                    : __(sprintf('snapshot_state.label.%s', $state));
            });
    }
}
