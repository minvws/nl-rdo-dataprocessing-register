<?php

declare(strict_types=1);

namespace App\Filament\Actions\SnapshotTransition;

use App\Facades\Snapshot as SnapshotFacade;
use App\Filament\Infolists\Snapshot\ViewSnapshotSections;
use App\Models\Snapshot;
use App\Models\States\SnapshotState;

class ApproveAction extends SnapshotTransitionAction
{
    public static function makeForSnapshotState(Snapshot $snapshot, SnapshotState $snapshotState): static
    {
        $action = parent::makeForSnapshotState($snapshot, $snapshotState)
            ->icon('heroicon-o-check-badge')
            ->schema([
                ViewSnapshotSections::approveNotReadyNotice(),
            ]);

        if (SnapshotFacade::isReadyToApprove($snapshot)) {
            return $action;
        }

        return $action
            ->color('warning')
            ->icon('heroicon-o-exclamation-triangle');
    }
}
