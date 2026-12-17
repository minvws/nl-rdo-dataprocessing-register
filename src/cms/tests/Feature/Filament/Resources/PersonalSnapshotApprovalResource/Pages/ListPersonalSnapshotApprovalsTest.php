<?php

declare(strict_types=1);

use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Filament\Resources\PersonalSnapshotApprovalResource;
use App\Filament\Resources\PersonalSnapshotApprovalResource\Pages\ListPersonalSnapshotApprovalItems;
use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Models\Algorithm\AlgorithmRecord;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Tests\Helpers\FilamentTestHelper;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('loads the list page', function (): void {
    $this->asFilamentUser()
        ->get(PersonalSnapshotApprovalResource::getUrl())
        ->assertSuccessful();
});

it('loads the list items', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);

    $snapshotApprovals = SnapshotApproval::factory()
        ->recycle($organisation)
        ->count(5)
        ->create([
            'assigned_to' => $user,
            'snapshot_id' => Snapshot::factory()->state([
                'state' => Approved::$name,
            ]),
        ]);

    $snapshots = $snapshotApprovals->map(static function (SnapshotApproval $snapshotApproval): Snapshot {
        return $snapshotApproval->snapshot;
    });

    $this->asFilamentUser($user)
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class, ['activeTab' => ListPersonalSnapshotApprovalItems::TAB_ID_ALL])
        ->assertCanSeeTableRecords($snapshots);
});

it('loads correct list of items in all tabs', function (string $activeTab, int $assertCount): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);

    SnapshotApproval::factory()
        ->recycle($organisation)
        ->count(3)
        ->state(new Sequence(
            ['status' => SnapshotApprovalStatus::APPROVED],
            ['status' => SnapshotApprovalStatus::DECLINED],
            ['status' => SnapshotApprovalStatus::UNKNOWN],
        ))
        ->create([
            'assigned_to' => $user,
            'snapshot_id' => Snapshot::factory()->state([
                'state' => Approved::$name,
            ]),
        ]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class, ['activeTab' => $activeTab])
        ->assertCountTableRecords($assertCount);
})->with([
    [ListPersonalSnapshotApprovalItems::TAB_ID_ALL, 3],
    [ListPersonalSnapshotApprovalItems::TAB_ID_REVIEWED, 2],
    [ListPersonalSnapshotApprovalItems::TAB_ID_UNREVIEWED, 1],
]);

it('can bulk approve', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);

    $snapshotApprovalApproved = SnapshotApproval::factory()
        ->recycle($organisation)
        ->create([
            'assigned_to' => $user,
            'snapshot_id' => Snapshot::factory()->state([
                'state' => Approved::$name,
            ]),
            'status' => SnapshotApprovalStatus::APPROVED,
        ]);
    $snapshotApprovalDeclined = SnapshotApproval::factory()
        ->recycle($organisation)
        ->create([
            'assigned_to' => $user,
            'snapshot_id' => Snapshot::factory()->state([
                'state' => Approved::$name,
            ]),
            'status' => SnapshotApprovalStatus::DECLINED,
        ]);
    $snapshotApprovalUnknown = SnapshotApproval::factory()
        ->recycle($organisation)
        ->create([
            'assigned_to' => $user,
            'snapshot_id' => Snapshot::factory()->state([
                'state' => Approved::$name,
            ]),
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class, ['activeTab' => ListPersonalSnapshotApprovalItems::TAB_ID_ALL])
        ->assertCountTableRecords(3)
        ->assertCanSeeTableRecords([
            $snapshotApprovalApproved->snapshot,
            $snapshotApprovalDeclined->snapshot,
            $snapshotApprovalUnknown->snapshot,
        ])
        ->callTableBulkAction('snapshot_approval_approve', [
            $snapshotApprovalUnknown->snapshot,
        ])
        ->assertHasNoTableBulkActionErrors()
        ->assertSuccessful();

    $this->assertDatabaseHas(SnapshotApproval::class, [
        'id' => $snapshotApprovalUnknown->id,
        'status' => SnapshotApprovalStatus::APPROVED, // updated
    ]);
});

it('opens on the unsigned tab', function (): void {
    $this->asFilamentUser()
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class)
        ->assertSet('activeTab', ListPersonalSnapshotApprovalItems::TAB_ID_UNREVIEWED);
});

it('shows an introduction for each tab below the tabs', function (string $activeTab): void {
    $this->asFilamentUser()
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class, ['activeTab' => $activeTab])
        ->assertSeeInOrder([
            __('general.all'),
            __(sprintf('snapshot_approval.tab_intro.%s', $activeTab)),
        ]);
})->with([
    ListPersonalSnapshotApprovalItems::TAB_ID_UNREVIEWED,
    ListPersonalSnapshotApprovalItems::TAB_ID_REVIEWED,
    ListPersonalSnapshotApprovalItems::TAB_ID_ALL,
]);

it('starts signing at the first unsigned snapshot in the list', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $older = Snapshot::factory()->recycle($organisation)->create(['created_at' => now()->subDays(2)]);
    $newer = Snapshot::factory()->recycle($organisation)->create(['created_at' => now()->subDay()]);
    $signed = Snapshot::factory()->recycle($organisation)->create(['created_at' => now()]);

    foreach ([$older, $newer] as $snapshot) {
        SnapshotApproval::factory()->for($snapshot)->for($user, 'assignedTo')->create(['status' => SnapshotApprovalStatus::UNKNOWN]);
    }
    SnapshotApproval::factory()->for($signed)->for($user, 'assignedTo')->create(['status' => SnapshotApprovalStatus::APPROVED]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class)
        ->assertActionHasUrl('start_signing', ViewSnapshot::getUrl(['record' => $newer]));
});

it('hides the start button when nothing is left to sign', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    SnapshotApproval::factory()
        ->for(Snapshot::factory()->recycle($organisation))
        ->for($user, 'assignedTo')
        ->create(['status' => SnapshotApprovalStatus::APPROVED]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class)
        ->assertActionHidden('start_signing');
});

it('falls back to the unsigned tab for an unknown tab', function (): void {
    $this->asFilamentUser()
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class, ['activeTab' => 'unknown'])
        ->assertSet('activeTab', ListPersonalSnapshotApprovalItems::TAB_ID_UNREVIEWED)
        ->assertSee(__('snapshot_approval.tab_intro.unreviewed'));
});

it('counts the snapshots still to sign on the first tab', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    foreach ([SnapshotApprovalStatus::UNKNOWN, SnapshotApprovalStatus::UNKNOWN, SnapshotApprovalStatus::APPROVED] as $status) {
        SnapshotApproval::factory()
            ->for(Snapshot::factory()->recycle($organisation))
            ->for($user, 'assignedTo')
            ->create(['status' => $status]);
    }

    $tabs = $this->asFilamentUser($user)
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class)
        ->instance()
        ->getCachedTabs();

    expect($tabs[ListPersonalSnapshotApprovalItems::TAB_ID_UNREVIEWED]->getBadge())->toBe('2');
});

it('shows no count on the first tab when nothing is left to sign', function (): void {
    $tabs = $this->asFilamentUser()
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class)
        ->instance()
        ->getCachedTabs();

    expect($tabs[ListPersonalSnapshotApprovalItems::TAB_ID_UNREVIEWED]->getBadge())->toBeNull();
});

it('offers the source types of the snapshots as filter options', function (): void {
    $organisation = OrganisationTestHelper::create();
    Snapshot::factory()
        ->recycle($organisation)
        ->for(AlgorithmRecord::factory()->recycle($organisation), 'snapshotSource')
        ->create();

    $livewire = $this->asFilamentUser(UserTestHelper::createForOrganisation($organisation))
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class);

    expect(FilamentTestHelper::getTableFilterOptionLabels($livewire, 'snapshot_source_type'))
        ->toBe([__('algorithm_record.model_singular')]);
});

it('offers the snapshot states as filter options', function (): void {
    $livewire = $this->asFilamentUser()
        ->createLivewireTestable(ListPersonalSnapshotApprovalItems::class);

    expect(FilamentTestHelper::getTableFilterOptionLabels($livewire, 'state'))
        ->toContain(__(sprintf('snapshot_state.label.%s', Established::$name)));
});
