<?php

declare(strict_types=1);

use App\Enums\Authorization\Permission;
use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource;
use App\Filament\Resources\ResponsibleResource;
use App\Filament\Resources\SnapshotResource;
use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\RelatedSnapshotSource;
use App\Models\Responsible;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\SnapshotApprovalLog;
use App\Models\SnapshotData;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\InReview;
use App\Models\States\Snapshot\Obsolete;
use App\Models\StaticWebsiteSnapshotEntry;
use App\Models\Wpg\WpgProcessingRecord;
use Filament\Actions\Testing\TestAction;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('loads the snapshot', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee($snapshot->name);
});

it('loads the view page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);
    SnapshotApproval::factory()
        ->create(['snapshot_id' => $snapshot->id]);
    SnapshotApprovalLog::factory()
        ->create(['snapshot_id' => $snapshot->id]);

    $this->asFilamentOrganisationUser($organisation)
        ->get(SnapshotResource::getUrl('view', [
            'record' => $snapshot,
        ]))
        ->assertSuccessful();
});

it('loads the view page if snapshotSource is deleted', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [
        Permission::SNAPSHOT_VIEW,
    ]);

    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create([
            'deleted_at' => fake()->dateTime(),
        ]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create();
    SnapshotApproval::factory()
        ->create(['snapshot_id' => $snapshot->id]);
    SnapshotApprovalLog::factory()
        ->create(['snapshot_id' => $snapshot->id]);

    $this->withFilamentSession($user, $organisation)
        ->get(SnapshotResource::getUrl('view', ['record' => $snapshot]))
        ->assertSuccessful();
});

it('displays the snapshot approval count', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);
    SnapshotApproval::factory([
        'snapshot_id' => $snapshot->id,
        'status' => SnapshotApprovalStatus::APPROVED,
    ])->create();
    SnapshotApproval::factory([
        'snapshot_id' => $snapshot->id,
        'status' => SnapshotApprovalStatus::UNKNOWN,
    ])->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee('Ondertekeningen')
        ->assertSee('1 / 2');
});

it('can approve a snapshotApproval', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);
    $snapshotApproval = SnapshotApproval::factory()
        ->create([
            'snapshot_id' => $snapshot->id,
            'assigned_to' => $user->id,
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshotApproval->snapshot->getRouteKey(),
        ])
        ->mountInfolistAction('snapshot_approval_actions', 'snapshot_approval_approve_action')
        ->callInfolistAction('snapshot_approval_actions', 'snapshot_approval_approve_action', [], ['next' => false]);

    $this->assertDatabaseHas(SnapshotApproval::class, [
        'assigned_to' => $user->id,
        'status' => SnapshotApprovalStatus::APPROVED,
    ]);
});

it('can approve a snapshotApproval and view next', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);
    $snapshotApproval = SnapshotApproval::factory()
        ->for($snapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);
    $nextSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create();
    SnapshotApproval::factory()
        ->for($nextSnapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshotApproval->snapshot->getRouteKey(),
        ])
        ->mountInfolistAction('snapshot_approval_actions', 'snapshot_approval_approve_action')
        ->callInfolistAction('snapshot_approval_actions', 'snapshot_approval_approve_action', [], ['next' => true])
        ->assertRedirect(ViewSnapshot::getUrl(['record' => $nextSnapshot]));

    $this->assertDatabaseHas(SnapshotApproval::class, [
        'assigned_to' => $user->id,
        'status' => SnapshotApprovalStatus::APPROVED,
    ]);
});

it('can decline a snapshotApproval', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);
    $snapshotApproval = SnapshotApproval::factory()
        ->create([
            'snapshot_id' => $snapshot->id,
            'assigned_to' => $user->id,
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshotApproval->snapshot->getRouteKey(),
        ])
        ->mountInfolistAction('snapshot_approval_actions', 'snapshot_approval_decline_action')
        ->callInfolistAction('snapshot_approval_actions', 'snapshot_approval_decline_action', [], ['next' => false]);

    $this->assertDatabaseHas(SnapshotApproval::class, [
        'assigned_to' => $user->id,
        'status' => SnapshotApprovalStatus::DECLINED,
    ]);
});

it('can decline a snapshotApproval and view next', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);
    $snapshotApproval = SnapshotApproval::factory()
        ->for($snapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);
    $nextSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create();
    SnapshotApproval::factory()
        ->for($nextSnapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshotApproval->snapshot->getRouteKey(),
        ])
        ->mountInfolistAction('snapshot_approval_actions', 'snapshot_approval_decline_action')
        ->callInfolistAction('snapshot_approval_actions', 'snapshot_approval_decline_action', [], ['next' => true])
        ->assertRedirect(ViewSnapshot::getUrl(['record' => $nextSnapshot]));

    $this->assertDatabaseHas(SnapshotApproval::class, [
        'assigned_to' => $user->id,
        'status' => SnapshotApprovalStatus::DECLINED,
    ]);
});

it('can transition to a new state with all approved', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);
    SnapshotApproval::factory()->create([
        'snapshot_id' => $snapshot->id,
        'status' => SnapshotApprovalStatus::APPROVED,
    ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->callAction(TestAction::make('snapshot_transition_to_approved')->schemaComponent('snapshot_review_actions', 'infolist'));

    $this->assertDatabaseHas(Snapshot::class, [
        'state' => Approved::$name,
    ]);
});

it('reloads the page after a transition', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->callAction(TestAction::make('snapshot_transition_to_approved')->schemaComponent('snapshot_review_actions', 'infolist'))
        ->assertRedirect(ViewSnapshot::getUrl(['record' => $snapshot]));
});

it('shows the approve button below the version content', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionExists(TestAction::make('snapshot_transition_to_approved')->schemaComponent('snapshot_review_actions', 'infolist'))
        ->assertActionDoesNotExist('snapshot_transition_to_approved');
});

it('shows the establish button below the signatures', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => Approved::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionExists(
            TestAction::make('snapshot_transition_to_established')->schemaComponent('snapshot_establish_actions', 'infolist'),
        )
        ->assertActionDoesNotExist('snapshot_transition_to_established');
});

it('shows the transition button for all states', function (string $currentState, string $expectedState): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => $currentState,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionExists(
            TestAction::make(sprintf('snapshot_transition_to_%s', $expectedState))
                ->schemaComponent('snapshot_properties_actions', 'infolist'),
        );
})->with([
    [InReview::$name, Obsolete::$name],
    [Approved::$name, Obsolete::$name],
    [Established::$name, Obsolete::$name],
]);

it('displays approval-data of the current user', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => Approved::class,
        ]);
    SnapshotApproval::factory()
        ->for($snapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::APPROVED,
        ]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee(__('snapshot_approval.reviewed_at'))
        ->assertSee(__(sprintf('snapshot_approval_status.%s', SnapshotApprovalStatus::APPROVED->value)));
});

it('does not display approval-data if none given', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertDontSee(__('snapshot_approval.reviewed_at'));
});

it('displays the url of a published snapshot', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create([
            'state' => Established::class,
        ]);
    $staticWebsiteSnapshotEntry = StaticWebsiteSnapshotEntry::factory()
        ->recycle($organisation)
        ->create([
            'snapshot_id' => $snapshot->id,
            'end_date' => null,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee($staticWebsiteSnapshotEntry->url);
});

it('shows since when a snapshot is on the public website', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for(AvgResponsibleProcessingRecord::factory()->recycle($organisation), 'snapshotSource')
        ->create(['state' => Established::class]);
    StaticWebsiteSnapshotEntry::factory()
        ->recycle($organisation)
        ->create([
            'snapshot_id' => $snapshot->id,
            'start_date' => '2026-03-01 10:00:00',
            'end_date' => null,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee(__('snapshot.public_website_since', ['start' => '01-03-2026']));
});

it('shows when an obsolete snapshot was on the public website', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for(AvgResponsibleProcessingRecord::factory()->recycle($organisation), 'snapshotSource')
        ->create(['state' => Obsolete::class]);
    StaticWebsiteSnapshotEntry::factory()
        ->recycle($organisation)
        ->create([
            'snapshot_id' => $snapshot->id,
            'start_date' => '2026-03-01 10:00:00',
            'end_date' => '2026-04-01 10:00:00',
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee(__('snapshot.public_website_from_to', ['start' => '01-03-2026', 'end' => '01-04-2026']));
});

it('shows an established snapshot as scheduled for publication', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create(['public_from' => fake()->dateTimeBetween('+1 day', '+1 year')]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->withSnapshotData(['public_markdown' => fake()->sentence()])
        ->create(['state' => Established::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee(__('snapshot.public_website_scheduled'));
});

it('shows a snapshot that is not established as not published', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for(AvgResponsibleProcessingRecord::factory()->recycle($organisation), 'snapshotSource')
        ->create(['state' => InReview::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee(__('snapshot.public_website_not_published'));
});

it('can render the page if snapshot has no snapshot-data', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertOk();
});

it('can render the page if snapshot-data has no public_markdown', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);
    SnapshotData::factory()
        ->for($snapshot)
        ->create([
            'public_markdown' => null,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertOk();
});

it('can render related entities in public markdown', function (): void {
    $repsonsiblePublicMarkdown = fake()->sentence();
    $avgResponsibleProcessingRecordPublicMarkdown = fake()->sentence();

    $organisation = OrganisationTestHelper::create();
    $responsible = Responsible::factory()
        ->recycle($organisation)
        ->create();
    $responsibleSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($responsible, 'snapshotSource')
        ->create([
            'state' => Established::class,
        ]);
    SnapshotData::factory()
        ->for($responsibleSnapshot)
        ->create([
            'public_markdown' => $repsonsiblePublicMarkdown,
        ]);

    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $avgResponsibleProcessingRecordSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create([
            'state' => Established::class,
        ]);
    SnapshotData::factory()
        ->for($avgResponsibleProcessingRecordSnapshot)
        ->create([
            'public_markdown' => sprintf('%s <!--- #App\Models\Responsible# --->', $avgResponsibleProcessingRecordPublicMarkdown),
            'private_markdown' => fake()->markdown(),
        ]);

    RelatedSnapshotSource::factory()
        ->create([
            'snapshot_id' => $avgResponsibleProcessingRecordSnapshot->id,
            'snapshot_source_id' => $responsible->id,
            'snapshot_source_type' => $responsible::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $avgResponsibleProcessingRecordSnapshot->getRouteKey(),
        ])
        ->assertSee([$avgResponsibleProcessingRecordPublicMarkdown, $repsonsiblePublicMarkdown]);
});

it('will not render related entities without public markdown', function (): void {
    $avgResponsibleProcessingRecordPublicMarkdown = fake()->sentence();

    $organisation = OrganisationTestHelper::create();
    $responsible = Responsible::factory()
        ->recycle($organisation)
        ->create();
    $responsibleSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($responsible, 'snapshotSource')
        ->create([
            'state' => Established::class,
        ]);
    SnapshotData::factory()
        ->for($responsibleSnapshot)
        ->create([
            'public_markdown' => null,
        ]);

    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $avgResponsibleProcessingRecordSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create([
            'state' => Established::class,
        ]);
    SnapshotData::factory()
        ->for($avgResponsibleProcessingRecordSnapshot)
        ->create([
            'public_markdown' => sprintf('%s <!--- #App\Models\Responsible# --->', $avgResponsibleProcessingRecordPublicMarkdown),
        ]);

    RelatedSnapshotSource::factory()
        ->create([
            'snapshot_id' => $avgResponsibleProcessingRecordSnapshot->id,
            'snapshot_source_id' => $responsible->id,
            'snapshot_source_type' => $responsible::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $avgResponsibleProcessingRecordSnapshot->getRouteKey(),
        ])
        ->assertSee([$avgResponsibleProcessingRecordPublicMarkdown]);
});

it('will not fail if no template is specified for a related entity', function (): void {
    $wpgProcessingRecordPublicMarkdown = fake()->sentence();
    $avgResponsibleProcessingRecordPublicMarkdown = fake()->sentence();

    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory() // assuming this will never be related to an avg-record, I can abuse it here
        ->recycle($organisation)
        ->create();
    $wpgProcessingRecordSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($wpgProcessingRecord, 'snapshotSource')
        ->create([
            'state' => Established::class,
        ]);
    SnapshotData::factory()
        ->for($wpgProcessingRecordSnapshot)
        ->create([
            'public_markdown' => $wpgProcessingRecordPublicMarkdown,
        ]);

    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $avgResponsibleProcessingRecordSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create([
            'state' => Established::class,
        ]);
    SnapshotData::factory()
        ->for($avgResponsibleProcessingRecordSnapshot)
        ->create([
            'public_markdown' => sprintf(
                '%s <!--- #App\Models\Wpg\WpgProcessingRecord# --->',
                $avgResponsibleProcessingRecordPublicMarkdown,
            ),
        ]);

    RelatedSnapshotSource::factory()
        ->create([
            'snapshot_id' => $avgResponsibleProcessingRecordSnapshot->id,
            'snapshot_source_id' => $wpgProcessingRecord->id,
            'snapshot_source_type' => $wpgProcessingRecord::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $avgResponsibleProcessingRecordSnapshot->getRouteKey(),
        ])
        ->assertSee([$avgResponsibleProcessingRecordPublicMarkdown])
        ->assertDontSee([$wpgProcessingRecordPublicMarkdown]);
});

it('can export to pdf', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->withSnapshotData()
        ->create([
            'state' => InReview::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->callAction(TestAction::make('export_to_pdf')->schemaComponent('snapshot_properties_actions', 'infolist'))
        ->assertFileDownloaded();
});

it('can not export to pdf is no snapshot-data available', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionDoesNotExist(TestAction::make('export_to_pdf')->schemaComponent('snapshot_properties_actions', 'infolist'));
});

it('has a next button if available', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);
    SnapshotApproval::factory()
        ->for($snapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);
    $nextSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);
    SnapshotApproval::factory()
        ->for($nextSnapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionEnabled('approve_view_next');
});

it('has no next button if none available', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);
    SnapshotApproval::factory()
        ->for($snapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionDisabled('approve_view_next');
});

it('has no next button if no permission', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [Permission::SNAPSHOT_VIEW]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);
    SnapshotApproval::factory()
        ->for($snapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);
    $nextSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);
    SnapshotApproval::factory()
        ->for($nextSnapshot)
        ->for($user, 'assignedTo')
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->withFilamentSession($user, $organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionDisabled('approve_view_next');
});

it('warns in the approve modal about related entities that are not established yet', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);
    $responsible = Responsible::factory()
        ->recycle($organisation)
        ->create();
    RelatedSnapshotSource::factory()
        ->for($snapshot)
        ->create([
            'snapshot_source_id' => $responsible->id,
            'snapshot_source_type' => Responsible::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->mountAction(TestAction::make('snapshot_transition_to_approved')->schemaComponent('snapshot_review_actions', 'infolist'))
        ->assertMountedActionModalSee([
            __('snapshot.approve_not_ready'),
            trans_choice('snapshot_transition.establish.related_snapshot_sources_not_approved', 1),
        ]);
});

it('walks through all unsigned snapshots in list order when skipping', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $snapshots = collect([3, 2, 1])->map(static function (int $daysAgo) use ($organisation, $user): Snapshot {
        $snapshot = Snapshot::factory()->recycle($organisation)->create(['created_at' => now()->subDays($daysAgo)]);
        SnapshotApproval::factory()->for($snapshot)->for($user, 'assignedTo')->create(['status' => SnapshotApprovalStatus::UNKNOWN]);

        return $snapshot;
    });
    [$oldest, $middle, $newest] = $snapshots->all();

    $this->asFilamentUser($user);

    expect(ViewSnapshot::getNext($newest)->id->toString())->toBe($middle->id->toString())
        ->and(ViewSnapshot::getNext($middle)->id->toString())->toBe($oldest->id->toString())
        ->and(ViewSnapshot::getNext($oldest)->id->toString())->toBe($newest->id->toString());
});

it('shows a snapshot with related sources without a link when the user cannot open them', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisationWithPermissions($organisation, [Permission::SNAPSHOT_VIEW]);
    $responsible = Responsible::factory()->recycle($organisation)->create(['name' => 'Verantwoordelijke X']);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for(AvgResponsibleProcessingRecord::factory()->recycle($organisation), 'snapshotSource')
        ->create(['state' => Approved::class]);
    SnapshotData::factory()->for($snapshot)->create();
    RelatedSnapshotSource::factory()->create([
        'snapshot_id' => $snapshot->id,
        'snapshot_source_id' => $responsible->id,
        'snapshot_source_type' => $responsible::class,
    ]);

    $this->withFilamentSession($user, $organisation);

    $this->get(ViewSnapshot::getUrl(['record' => $snapshot]))
        ->assertSuccessful()
        ->assertSee($responsible->getDisplayName())
        ->assertDontSee(ResponsibleResource::getUrl('view', ['record' => $responsible]));
});

it('walks through unsigned snapshots created in the same second', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $createdAt = now()->startOfSecond();
    $snapshots = collect(range(1, 3))->map(static function () use ($organisation, $user, $createdAt): Snapshot {
        $snapshot = Snapshot::factory()->recycle($organisation)->create(['created_at' => $createdAt]);
        SnapshotApproval::factory()->for($snapshot)->for($user, 'assignedTo')->create(['status' => SnapshotApprovalStatus::UNKNOWN]);

        return $snapshot;
    });

    $this->asFilamentUser($user);

    $first = ViewSnapshot::getNext($snapshots->first());
    $second = ViewSnapshot::getNext($first);
    $third = ViewSnapshot::getNext($second);
    $visited = [$first->id->toString(), $second->id->toString(), $third->id->toString()];

    expect($visited)->toHaveCount(3)->and(array_unique($visited))->toHaveCount(3);
});

it('does not warn on approve when no mandate holders are invited', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionHasColor(
            TestAction::make('snapshot_transition_to_approved')->schemaComponent('snapshot_review_actions', 'infolist'),
            Approved::$color->value,
        )
        ->assertActionDoesNotHaveIcon(
            TestAction::make('snapshot_transition_to_approved')->schemaComponent('snapshot_review_actions', 'infolist'),
            'heroicon-o-exclamation-triangle',
        )
        ->mountAction(TestAction::make('snapshot_transition_to_approved')->schemaComponent('snapshot_review_actions', 'infolist'))
        ->assertMountedActionModalDontSee(__('snapshot.approve_not_ready'));
});

it('shows how many mandate holders agreed in the progress steps', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => Approved::class,
        ]);
    SnapshotApproval::factory()
        ->for($snapshot)
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee('0 van 1 akkoord van mandaathouder')
        ->assertDontSee('akkoord van mandaathouders');
});

it('keeps the progress on signing when a mandate holder declined', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => Approved::class,
        ]);
    SnapshotApproval::factory()
        ->for($snapshot)
        ->create([
            'status' => SnapshotApprovalStatus::DECLINED,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSeeInOrder(['aria-current="step"', __('snapshot.workflow_sign'), __('snapshot.workflow_establish')], false);
});

it('does not offer signing while the version is in review', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => InReview::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertDontSee(__('snapshot_approval.not_invited'))
        ->assertSee(__('snapshot.review_read_first'));
});

it('names the confirm button in the transition modal after the transition', function (
    string $currentState,
    string $transition,
    string|TestAction $action,
): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => $currentState,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->mountAction($action)
        ->assertMountedActionModalSee(__(sprintf('snapshot_state.transition.%s', $transition)))
        ->assertMountedActionModalDontSee(__('filament-actions::modal.actions.confirm.label'));
})->with([
    [
        InReview::class,
        Approved::$name, TestAction::make('snapshot_transition_to_approved')->schemaComponent(
            'snapshot_review_actions',
            'infolist',
)],
    [
        Approved::class,
        Established::$name, TestAction::make('snapshot_transition_to_established')->schemaComponent(
            'snapshot_establish_actions',
            'infolist',
)],
]);

it('shows establish as ready when everything is in order', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => Approved::class,
        ]);
    SnapshotApproval::factory()
        ->for($snapshot)
        ->create([
            'status' => SnapshotApprovalStatus::APPROVED,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionHasColor(
            TestAction::make('snapshot_transition_to_established')->schemaComponent('snapshot_establish_actions', 'infolist'),
            'success',
        )
        ->assertActionDoesNotHaveIcon(
            TestAction::make('snapshot_transition_to_established')->schemaComponent('snapshot_establish_actions', 'infolist'),
            'heroicon-o-exclamation-triangle',
        )
        ->mountAction(TestAction::make('snapshot_transition_to_established')->schemaComponent('snapshot_establish_actions', 'infolist'))
        ->assertMountedActionModalDontSee(__('snapshot.establish_not_ready'));
});

it('shows establish as not ready with what is still missing', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create([
            'state' => Approved::class,
        ]);
    RelatedSnapshotSource::factory()
        ->for($snapshot)
        ->for(Responsible::factory()->recycle($organisation), 'snapshotSource')
        ->create();
    SnapshotApproval::factory()
        ->for($snapshot)
        ->create([
            'status' => SnapshotApprovalStatus::APPROVED,
        ]);
    SnapshotApproval::factory()
        ->for($snapshot)
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionHasColor(
            TestAction::make('snapshot_transition_to_established')->schemaComponent('snapshot_establish_actions', 'infolist'),
            'warning',
        )
        ->assertActionHasIcon(
            TestAction::make('snapshot_transition_to_established')->schemaComponent('snapshot_establish_actions', 'infolist'),
            'heroicon-o-exclamation-triangle',
        )
        ->mountAction(TestAction::make('snapshot_transition_to_established')->schemaComponent('snapshot_establish_actions', 'infolist'))
        ->assertMountedActionModalSee(trans_choice('snapshot_transition.establish.related_snapshot_sources_not_approved', 1))
        ->assertMountedActionModalSee(__('snapshot_transition.establish.approvals_incomplete', ['approved' => 1, 'total' => 2]));
});

it('links to the established version when viewing another version', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $establishedSnapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create(['version' => 7, 'state' => Established::class]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create(['version' => 8, 'state' => InReview::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertSee(__('snapshot.version_number', ['version' => 7]))
        ->assertSeeHtml(ViewSnapshot::getUrl(['record' => $establishedSnapshot]));
});

it('only shows the pdf export in the properties block on an obsolete version', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->withSnapshotData()
        ->create([
            'state' => Obsolete::class,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->assertActionExists(TestAction::make('export_to_pdf')->schemaComponent('snapshot_properties_actions', 'infolist'))
        ->assertActionDoesNotExist(
            TestAction::make('snapshot_transition_to_obsolete')->schemaComponent('snapshot_properties_actions', 'infolist'),
        );
});

it('refreshes the page when a signature changes', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->create(['state' => Approved::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSnapshot::class, [
            'record' => $snapshot->getRouteKey(),
        ])
        ->dispatch(ViewSnapshot::REFRESH_LIVEWIRE_COMPONENT)
        ->assertOk();
});

it('links back to the view page of the record', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($record, 'snapshotSource')
        ->create(['state' => InReview::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->get(SnapshotResource::getUrl('view', ['record' => $snapshot]))
        ->assertSee(AvgResponsibleProcessingRecordResource::getUrl('view', ['record' => $record]))
        ->assertSee(__('general.back_to_view'));
});
