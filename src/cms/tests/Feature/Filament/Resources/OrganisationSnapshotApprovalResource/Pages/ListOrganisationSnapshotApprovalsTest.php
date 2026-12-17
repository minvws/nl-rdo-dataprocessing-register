<?php

declare(strict_types=1);

use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Filament\Resources\OrganisationSnapshotApprovalResource\Pages\ListOrganisationSnapshotApprovalItems;
use App\Models\Algorithm\AlgorithmRecord;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\InReview;
use App\Models\States\Snapshot\Obsolete;
use App\ValueObjects\CalendarDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Tests\Helpers\FilamentTestHelper;
use Tests\Helpers\Model\OrganisationTestHelper;

it('loads the list page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshotApprovals = SnapshotApproval::factory()
        ->recycle($organisation)
        ->count(5)
        ->create([
            'snapshot_id' => Snapshot::factory(state: [
                'state' => Approved::$name,
            ]),
        ]);

    $snapshots = collect($snapshotApprovals)
        ->map(static function (SnapshotApproval $snapshotApproval): Snapshot {
            return $snapshotApproval->snapshot;
        });

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListOrganisationSnapshotApprovalItems::class)
        ->assertCanSeeTableRecords($snapshots);
});

it('filters the list on state', function (array $states, int $assertCount): void {
    $organisation = OrganisationTestHelper::create();
    Snapshot::factory()
        ->recycle($organisation)
        ->count(5)
        ->state([
            'snapshot_source_type' => AlgorithmRecord::class,
            'snapshot_source_id' => AlgorithmRecord::factory()->recycle($organisation),
        ])
        ->state(new Sequence(
            ['state' => Established::$name],
            ['state' => Established::$name],
            ['state' => Obsolete::$name],
            ['state' => InReview::$name],
            ['state' => Approved::$name],
        ))
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListOrganisationSnapshotApprovalItems::class)
        ->filterTable('latest_snapshot_state', ['states' => $states])
        ->assertCountTableRecords($assertCount);
})->with([
    'established and obsolete' => [[Established::$name, Obsolete::$name], 3],
    'in review and approved' => [[InReview::$name, Approved::$name], 2],
]);

it('splits approved versions into approved, signed and declined', function (): void {
    $organisation = OrganisationTestHelper::create();
    $signed = Snapshot::factory()->recycle($organisation)->create(['state' => Approved::class]);
    SnapshotApproval::factory()->for($signed)->create(['status' => SnapshotApprovalStatus::APPROVED]);
    $waiting = Snapshot::factory()->recycle($organisation)->create(['state' => Approved::class]);
    SnapshotApproval::factory()->for($waiting)->create(['status' => SnapshotApprovalStatus::UNKNOWN]);
    $declined = Snapshot::factory()->recycle($organisation)->create(['state' => Approved::class]);
    SnapshotApproval::factory()->for($declined)->create(['status' => SnapshotApprovalStatus::DECLINED]);
    $inReview = Snapshot::factory()->recycle($organisation)->create(['state' => InReview::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListOrganisationSnapshotApprovalItems::class)
        ->filterTable('latest_snapshot_state', ['states' => ['signed']])
        ->assertCanSeeTableRecords([$signed])
        ->assertCanNotSeeTableRecords([$waiting, $declined, $inReview])
        ->assertSee(__('snapshot_state.label.signed'))
        ->filterTable('latest_snapshot_state', ['states' => ['signed', InReview::$name]])
        ->assertCanSeeTableRecords([$signed, $inReview])
        ->assertCanNotSeeTableRecords([$waiting])
        ->filterTable('latest_snapshot_state', ['states' => [Approved::$name]])
        ->assertCanSeeTableRecords([$waiting])
        ->assertCanNotSeeTableRecords([$signed, $declined, $inReview])
        ->filterTable('latest_snapshot_state', ['states' => ['declined']])
        ->assertCanSeeTableRecords([$declined])
        ->assertCanNotSeeTableRecords([$signed, $waiting, $inReview]);
});

it('offers the source types of the snapshots as filter options', function (): void {
    $organisation = OrganisationTestHelper::create();
    Snapshot::factory()
        ->recycle($organisation)
        ->for(AlgorithmRecord::factory()->recycle($organisation), 'snapshotSource')
        ->create();

    $livewire = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListOrganisationSnapshotApprovalItems::class);

    expect(FilamentTestHelper::getTableFilterOptionLabels($livewire, 'snapshot_source_type'))
        ->toBe([__('algorithm_record.model_singular')]);
});

it('filters established versions whose periodic review has expired', function (): void {
    $organisation = OrganisationTestHelper::create();
    $create = static function (string $reviewAt) use ($organisation): Snapshot {
        return Snapshot::factory()
            ->recycle($organisation)
            ->for(AvgResponsibleProcessingRecord::factory()->recycle($organisation)->state([
                'review_at' => CalendarDate::instance(CarbonImmutable::parse($reviewAt)),
            ]), 'snapshotSource')
            ->create(['state' => Established::class]);
    };
    $expired = $create('yesterday');
    $notExpired = $create('tomorrow');
    $notReviewable = Snapshot::factory()
        ->recycle($organisation)
        ->for(AlgorithmRecord::factory()->recycle($organisation), 'snapshotSource')
        ->create(['state' => Established::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListOrganisationSnapshotApprovalItems::class)
        ->filterTable('latest_snapshot_state', ['states' => ['review_expired']])
        ->assertCanSeeTableRecords([$expired])
        ->assertCanNotSeeTableRecords([$notExpired, $notReviewable])
        ->filterTable('latest_snapshot_state', ['states' => [Established::$name]])
        ->assertCanSeeTableRecords([$notExpired, $notReviewable])
        ->assertCanNotSeeTableRecords([$expired]);
});
