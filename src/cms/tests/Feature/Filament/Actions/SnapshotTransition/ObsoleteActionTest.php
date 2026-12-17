<?php

declare(strict_types=1);

use App\Filament\Actions\SnapshotTransition\ObsoleteAction;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\Obsolete;
use App\Models\States\SnapshotState;
use App\Models\StaticWebsiteSnapshotEntry;

it('can make the action', function (): void {
    $snapshot = Snapshot::factory()->create();
    $snapshotState = SnapshotState::make(Obsolete::$name, $snapshot);
    $inReviewAction = ObsoleteAction::makeForSnapshotState($snapshot, $snapshotState);

    expect($inReviewAction)
        ->toBeInstanceOf(ObsoleteAction::class);
});

it('says the version disappears from the public website when it is published', function (): void {
    $snapshot = Snapshot::factory()
        ->for(AvgResponsibleProcessingRecord::factory(), 'snapshotSource')
        ->create(['state' => Established::class]);
    StaticWebsiteSnapshotEntry::factory()
        ->create([
            'snapshot_id' => $snapshot->id,
            'end_date' => null,
        ]);

    $action = ObsoleteAction::makeForSnapshotState($snapshot, SnapshotState::make(Obsolete::$name, $snapshot));

    expect($action->getModalDescription())
        ->toContain(__('snapshot_state.confirm_description_obsolete_published'));
});

it('does not mention the public website when the version is not published', function (): void {
    $snapshot = Snapshot::factory()
        ->for(AvgResponsibleProcessingRecord::factory(), 'snapshotSource')
        ->create(['state' => Established::class]);

    $action = ObsoleteAction::makeForSnapshotState($snapshot, SnapshotState::make(Obsolete::$name, $snapshot));

    expect($action->getModalDescription())
        ->toBe(__('snapshot_state.confirm_description.obsolete'));
});
