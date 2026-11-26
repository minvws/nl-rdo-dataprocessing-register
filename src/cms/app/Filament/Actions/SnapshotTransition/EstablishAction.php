<?php

declare(strict_types=1);

namespace App\Filament\Actions\SnapshotTransition;

use App\Facades\Snapshot as SnapshotFacade;
use App\Filament\Infolists\Snapshot\ViewSnapshotSections;
use App\Models\Snapshot;
use App\Models\States\SnapshotState;

class EstablishAction extends SnapshotTransitionAction
{
    public static function makeForSnapshotState(Snapshot $snapshot, SnapshotState $snapshotState): static
    {
        $isReady = SnapshotFacade::isReadyToEstablish($snapshot);

        return parent::makeForSnapshotState($snapshot, $snapshotState)
            ->color($isReady ? 'success' : 'warning')
            ->icon($isReady ? null : 'heroicon-o-exclamation-triangle')
            ->schema([
                ViewSnapshotSections::establishNotReadyNotice(),
            ]);
    }
}
