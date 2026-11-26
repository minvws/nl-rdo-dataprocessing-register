<?php

declare(strict_types=1);

use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Filament\Resources\SystemResource;
use App\Filament\Resources\SystemResource\Pages\ViewSystem;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\InReview;
use App\Models\System;
use Tests\Helpers\Model\OrganisationTestHelper;

it('can load the ViewSystem page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->get(SystemResource::getUrl('view', ['record' => $system]))
        ->assertSuccessful();
});

it('links to the edit page and the latest version', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()
        ->recycle($organisation)
        ->create();
    Snapshot::factory()
        ->recycle($organisation)
        ->for($system, 'snapshotSource')
        ->create(['state' => Established::class, 'version' => 1]);
    $latest = Snapshot::factory()
        ->recycle($organisation)
        ->for($system, 'snapshotSource')
        ->create(['state' => InReview::class, 'version' => 2]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSystem::class, ['record' => $system->getRouteKey()])
        ->assertActionHasUrl('view_latest_snapshot', ViewSnapshot::getUrl(['record' => $latest]))
        ->assertActionHasUrl('edit', SystemResource::getUrl('edit', ['record' => $system]))
        ->assertActionHidden('snapshot_create_first')
        ->assertActionVisible('snapshot_create');
});

it('offers to create the first version directly', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSystem::class, ['record' => $system->getRouteKey()])
        ->assertActionHidden('view_latest_snapshot')
        ->assertActionVisible('edit')
        ->assertActionVisible('snapshot_create_first')
        ->assertActionHidden('snapshot_create');
});
