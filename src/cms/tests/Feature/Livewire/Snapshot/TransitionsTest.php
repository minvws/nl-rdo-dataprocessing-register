<?php

declare(strict_types=1);

use App\Livewire\Snapshot\Transitions;
use App\Models\Snapshot;
use App\Models\SnapshotTransition;
use Tests\Helpers\Model\OrganisationTestHelper;

it('can load the table', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create();
    $snapshotTransition = SnapshotTransition::factory()
        ->for($snapshot)
        ->create();
    $otherSnapshotTransition = SnapshotTransition::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Transitions::class, [
            'snapshot' => $snapshot,
        ])
        ->assertCanSeeTableRecords([$snapshotTransition])
        ->assertCanNotSeeTableRecords([$otherSnapshotTransition]);
});
