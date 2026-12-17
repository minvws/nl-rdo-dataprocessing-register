<?php

declare(strict_types=1);

use App\Enums\Authorization\Permission;
use App\Enums\Authorization\Role;
use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Filament\Resources\OrganisationUserResource;
use App\Livewire\Snapshot\Approvals;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\InReview;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('can request a mandateholder as reviewer', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
    ]);
    $approvalRequestUser = User::factory()
        ->hasOrganisationRole(Role::MANDATE_HOLDER, $organisation)
        ->hasAttached($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->callAction(
            TestAction::make('snapshot_approval_request_action')->table(),
            ['user_ids' => [$approvalRequestUser->id]],
        )
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas(SnapshotApproval::class, [
        'assigned_to' => $approvalRequestUser->id,
    ]);
});

it('hides the invite action until the version is approved', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
    ]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => InReview::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->assertActionHidden(TestAction::make('snapshot_approval_request_action')->table());
});

it('hides the invite action when there is nobody left to invite', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
    ]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->assertActionHidden(TestAction::make('snapshot_approval_request_action')->table());
});

it('can not request a non-mandateholder as reviewer', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
    ]);
    $approvalRequestUser = User::factory()
        ->hasAttached($organisation)
        ->create();
    User::factory()
        ->hasOrganisationRole(Role::MANDATE_HOLDER, $organisation)
        ->hasAttached($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->callAction(
            TestAction::make('snapshot_approval_request_action')->table(),
            ['user_ids' => [$approvalRequestUser->id]],
        )
        ->assertHasActionErrors(['user_ids']);
});

it('can not request a mandateholder from another organisation as reviewer', function (): void {
    $organisation = OrganisationTestHelper::create();
    $otherOrganisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
    ]);
    $approvalRequestUser = User::factory()
        ->hasOrganisationRole(Role::MANDATE_HOLDER, $otherOrganisation)
        ->hasAttached($otherOrganisation)
        ->create();
    User::factory()
        ->hasOrganisationRole(Role::MANDATE_HOLDER, $organisation)
        ->hasAttached($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->callAction(
            TestAction::make('snapshot_approval_request_action')->table(),
            ['user_ids' => [$approvalRequestUser->id]],
        )
        ->assertHasActionErrors(['user_ids']);
});

it('can delete a reviewer', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_DELETE,
    ]);
    $approvalRequestUser = User::factory()
        ->hasOrganisationRole(Role::MANDATE_HOLDER, $organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create();
    $snapshotApproval = SnapshotApproval::factory()->create([
        'snapshot_id' => $snapshot->id,
        'assigned_to' => $approvalRequestUser->id,
        'notified_at' => null,
    ]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->selectTableRecords([$snapshotApproval])
        ->callAction(TestAction::make('snapshot_approval_notify_bulk_delete')->table()->bulk())
        ->assertHasNoActionErrors();

    $this->assertDatabaseMissing(SnapshotApproval::class, [
        'assigned_to' => $approvalRequestUser->id,
    ]);
});

it('renders a status text alternative', function (SnapshotApprovalStatus $status, string $label): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create();
    SnapshotApproval::factory()
        ->for($snapshot)
        ->create(['status' => $status]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->loadTable()
        ->assertSeeHtml(sprintf('<span class="sr-only">%s</span>', $label));
})->with([
    [SnapshotApprovalStatus::APPROVED, 'Akkoord'],
    [SnapshotApprovalStatus::DECLINED, 'Niet akkoord'],
    [SnapshotApprovalStatus::UNKNOWN, 'Nog niet ondertekend'],
]);

it('can not request a member who is only mandateholder in another organisation as reviewer', function (): void {
    $organisation = OrganisationTestHelper::create();
    $otherOrganisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
    ]);
    $approvalRequestUser = User::factory()
        ->hasOrganisationRole(Role::MANDATE_HOLDER, $otherOrganisation)
        ->hasAttached($organisation)
        ->hasAttached($otherOrganisation)
        ->create();
    User::factory()
        ->hasOrganisationRole(Role::MANDATE_HOLDER, $organisation)
        ->hasAttached($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->callAction(
            TestAction::make('snapshot_approval_request_action')->table(),
            ['user_ids' => [$approvalRequestUser->id]],
        )
        ->assertHasActionErrors(['user_ids']);
});

it('shows that there are no mandate holders with a link to create a user', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
        Permission::USER_ROLE_ORGANISATION_MANAGE,
    ]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->assertSee(__('snapshot_approval.no_mandate_holders'))
        ->assertActionVisible(TestAction::make('create_mandate_holder')->table())
        ->assertActionHasUrl(
            TestAction::make('create_mandate_holder')->table(),
            OrganisationUserResource::getUrl('create'),
        );
});

it('shows that there are no mandate holders without a link when the user can not create users', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
    ]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->assertSee(__('snapshot_approval.no_mandate_holders'))
        ->assertActionHidden(TestAction::make('create_mandate_holder')->table());
});

it('shows that there are no mandate holders when the user is the only one', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
    ]);
    $user->organisationRoles()->create([
        'organisation_id' => $organisation->id,
        'role' => Role::MANDATE_HOLDER,
    ]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->assertSee(__('snapshot_approval.no_mandate_holders'));
});

it('does not show that there are no mandate holders when one can be invited', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_APPROVAL_CREATE,
    ]);
    User::factory()
        ->hasOrganisationRole(Role::MANDATE_HOLDER, $organisation)
        ->hasAttached($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(Approvals::class, [
            'snapshot' => $snapshot,
        ])
        ->assertDontSee(__('snapshot_approval.no_mandate_holders'));
});
