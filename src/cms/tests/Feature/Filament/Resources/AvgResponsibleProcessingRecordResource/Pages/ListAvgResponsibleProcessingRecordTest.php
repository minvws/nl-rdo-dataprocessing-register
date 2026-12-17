<?php

declare(strict_types=1);

use App\Enums\ProcessingRecordPriority;
use App\Enums\RegisterLayout;
use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\CreateAvgResponsibleProcessingRecord;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\ListAvgResponsibleProcessingRecords;
use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\DataBreachRecord;
use App\Models\Department;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Processor;
use App\Models\Responsible;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\InReview;
use App\Models\States\Snapshot\Obsolete;
use App\Models\StaticWebsiteCheck;
use App\Models\StaticWebsiteSnapshotEntry;
use App\Models\System;
use App\Models\Tag;
use App\ValueObjects\CalendarDate;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Tests\Helpers\FilamentTestHelper;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('loads the list page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecords = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->count(5)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->assertCanSeeTableRecords($avgResponsibleProcessingRecords);
});

it('loads the page with all layouts', function (RegisterLayout $registerLayout): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => $registerLayout]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->assertOk()
        ->assertActionHasUrl('create', CreateAvgResponsibleProcessingRecord::getUrl());
})->with(RegisterLayout::cases());

it('loads the list page with an action for a published record', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create(['public_from' => fake()->date()]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create(['state' => Established::$name]);
    $staticWebsiteCheck = StaticWebsiteCheck::factory()
        ->createForSnapshot($snapshot->id);
    StaticWebsiteSnapshotEntry::factory()
        ->create([
            'last_static_website_check_id' => $staticWebsiteCheck->id,
            'snapshot_id' => $snapshot->id,
            'end_date' => null,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->assertCanSeeTableRecords([$avgResponsibleProcessingRecord])
        ->callTableAction('static-website', $avgResponsibleProcessingRecord);
});

it('can export', function (): void {
    $organisation = OrganisationTestHelper::create();
    AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->withSnapshots(1)
        ->create();

    $listPage = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class);

    $listPage->callAction('export');

    $this->restoreFilamentSession();

    $listPage->assertHasNoActionErrors()
        ->assertNotified();
});

it('filters records by the status of their latest version', function (): void {
    $organisation = OrganisationTestHelper::create();
    $histories = [
        [Obsolete::class, Established::class],
        [Established::class, Obsolete::class],
        [Established::class, InReview::class],
    ];
    [$established, $olderEstablished, $inReview] = collect($histories)
        ->map(static function (array $states) use ($organisation): AvgResponsibleProcessingRecord {
            $record = AvgResponsibleProcessingRecord::factory()
                ->recycle($organisation)
                ->create(['review_at' => null]);
            foreach ($states as $index => $state) {
                Snapshot::factory()
                    ->recycle($organisation)
                    ->for($record, 'snapshotSource')
                    ->create(['state' => $state, 'version' => $index + 1]);
            }

            return $record;
        })
        ->all();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->filterTable('latest_snapshot_state', ['states' => [InReview::$name]])
        ->assertCanSeeTableRecords([$inReview])
        ->assertCanNotSeeTableRecords([$established, $olderEstablished])
        ->filterTable('latest_snapshot_state', ['states' => [Established::$name]])
        ->assertCanSeeTableRecords([$established, $olderEstablished])
        ->assertCanNotSeeTableRecords([$inReview])
        ->filterTable('latest_snapshot_state', ['states' => [InReview::$name, Established::$name]])
        ->assertCanSeeTableRecords([$established, $olderEstablished, $inReview]);
});

it('filters records without a version', function (): void {
    $organisation = OrganisationTestHelper::create();
    $withoutVersion = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $withVersion = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    Snapshot::factory()
        ->recycle($organisation)
        ->for($withVersion, 'snapshotSource')
        ->create(['state' => InReview::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->filterTable('latest_snapshot_state', ['states' => ['none']])
        ->assertCanSeeTableRecords([$withoutVersion])
        ->assertCanNotSeeTableRecords([$withVersion]);
});

it('only offers filter options that are used by a record in the list', function (): void {
    $organisation = OrganisationTestHelper::create();
    $usedResponsible = Responsible::factory()
        ->recycle($organisation)
        ->create(['name' => 'Gebruikte verantwoordelijke']);
    Responsible::factory()
        ->recycle($organisation)
        ->create(['name' => 'Ongebruikte verantwoordelijke']);
    AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached($usedResponsible)
        ->create();

    $livewire = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class);

    expect(FilamentTestHelper::getTableFilterOptionLabels($livewire, 'responsible'))->toBe(['Gebruikte verantwoordelijke']);
});

it('only offers filter options that are used by a record matching the other filters', function (): void {
    $organisation = OrganisationTestHelper::create();
    $processor = Processor::factory()
        ->recycle($organisation)
        ->create();
    AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached($processor)
        ->hasAttached(Responsible::factory()->recycle($organisation)->state(['name' => 'Verantwoordelijke met verwerker']))
        ->create();
    AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached(Responsible::factory()->recycle($organisation)->state(['name' => 'Verantwoordelijke zonder verwerker']))
        ->create();

    $livewire = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->filterTable('processor', [$processor->id->toString()]);

    expect(FilamentTestHelper::getTableFilterOptionLabels($livewire, 'responsible'))->toBe(['Verantwoordelijke met verwerker']);
});

it('shows the status filter next to a button that shows the other filters', function (): void {
    $organisation = OrganisationTestHelper::create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->assertSeeInOrder([
            __('snapshot.filter_on_state'),
            __('general.filter'),
            __('tag.model_plural'),
            __('filament-tables::table.filters.actions.reset.label'),
        ]);
});

it('offers to remove the filters when they leave the list empty', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->assertActionHidden(TestAction::make('removeAllFilters')->table())
        ->filterTable('latest_snapshot_state', ['states' => [Established::$name]])
        ->assertCanNotSeeTableRecords([$record])
        ->callAction(TestAction::make('removeAllFilters')->table())
        ->assertCanSeeTableRecords([$record]);
});

it('resets the filters from the filter panel', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->filterTable('latest_snapshot_state', ['states' => [Established::$name]])
        ->assertCanNotSeeTableRecords([$record])
        ->callAction(TestAction::make('resetFilterPanel')->schemaComponent('filterActions', schema: 'tableFiltersForm'))
        ->assertCanSeeTableRecords([$record]);
});

it('narrows the filter options and counts to the other active filters', function (): void {
    $organisation = OrganisationTestHelper::create();
    $establishedResponsible = Responsible::factory()
        ->recycle($organisation)
        ->create(['name' => 'Verantwoordelijke met vastgestelde versie']);
    $draftResponsible = Responsible::factory()
        ->recycle($organisation)
        ->create(['name' => 'Verantwoordelijke zonder versie']);
    $established = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached($establishedResponsible)
        ->create(['review_at' => null]);
    Snapshot::factory()
        ->recycle($organisation)
        ->for($established, 'snapshotSource')
        ->create(['state' => Established::class]);
    AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached($draftResponsible)
        ->create();

    $livewire = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class);

    expect(FilamentTestHelper::getTableFilterOptionLabels($livewire, 'responsible'))->toContain('Verantwoordelijke zonder versie');

    $livewire->filterTable('latest_snapshot_state', ['states' => [Established::$name]]);

    expect(FilamentTestHelper::getTableFilterOptionLabels($livewire, 'responsible'))->toBe(['Verantwoordelijke met vastgestelde versie']);

    $livewire
        ->filterTable('latest_snapshot_state', ['states' => []])
        ->filterTable('responsible', [$draftResponsible->id->toString()])
        ->assertSeeInOrder(
            [
                __('snapshot.no_version'),
                '1',
                __('snapshot_state.label.in_review'),
                '0',
                __('snapshot_state.label.approved'),
                '0',
                __(
                    'snapshot_state.label.established',
                ), '0'],
        );
});

it('narrows the filter options and counts to the search term', function (): void {
    $organisation = OrganisationTestHelper::create();
    $established = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached(Responsible::factory()->recycle($organisation)->state(['name' => 'Verantwoordelijke van vastgesteld']))
        ->create(['name' => 'Vastgestelde verwerking']);
    Snapshot::factory()
        ->recycle($organisation)
        ->for($established, 'snapshotSource')
        ->create(['state' => Established::class]);
    AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached(Responsible::factory()->recycle($organisation)->state(['name' => 'Verantwoordelijke van concept']))
        ->create(['name' => 'Conceptverwerking']);

    $livewire = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->searchTable('Conceptverwerking');

    expect(FilamentTestHelper::getTableFilterOptionLabels($livewire, 'responsible'))->toBe(['Verantwoordelijke van concept']);

    $livewire->assertSeeInOrder([
        __('snapshot.no_version'),
        '1',
        __('snapshot_state.label.in_review'),
        '0',
        __('snapshot_state.label.approved'),
        '0',
        __('snapshot_state.label.established'),
        '0',
    ]);
});

it('filters established records with an expired periodic review', function (): void {
    $organisation = OrganisationTestHelper::create();
    $create = static function (string $state, ?string $reviewAt) use ($organisation): AvgResponsibleProcessingRecord {
        $record = AvgResponsibleProcessingRecord::factory()
            ->recycle($organisation)
            ->create(['review_at' => $reviewAt === null ? null : CalendarDate::instance(CarbonImmutable::parse($reviewAt))]);
        Snapshot::factory()
            ->recycle($organisation)
            ->for($record, 'snapshotSource')
            ->create(['state' => $state]);

        return $record;
    };
    $expired = $create(Established::class, 'yesterday');
    $notExpired = $create(Established::class, 'tomorrow');
    $withoutReview = $create(Established::class, null);
    $inReviewExpired = $create(InReview::class, 'yesterday');

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->filterTable('latest_snapshot_state', ['states' => ['review_expired']])
        ->assertCanSeeTableRecords([$expired])
        ->assertCanNotSeeTableRecords([$notExpired, $withoutReview, $inReviewExpired])
        ->filterTable('latest_snapshot_state', ['states' => [Established::$name]])
        ->assertCanSeeTableRecords([$notExpired, $withoutReview])
        ->assertCanNotSeeTableRecords([$expired, $inReviewExpired]);
});

it('links each status to its version', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($record, 'snapshotSource')
        ->create(['state' => Established::class, 'version' => 3]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->loadTable()
        ->assertSeeHtml('href="' . ViewSnapshot::getUrl(['record' => $snapshot]) . '"')
        ->assertSeeHtml(sprintf(
            'aria-label="%s: %s"',
            __('snapshot.version_number', ['version' => 3]),
            __('snapshot_state.label.established'),
        ));
});

it('shows an approved version without all signatures as awaiting signatures', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($record, 'snapshotSource')
        ->create(['state' => Approved::class]);
    SnapshotApproval::factory()
        ->for($snapshot)
        ->create(['status' => SnapshotApprovalStatus::UNKNOWN]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->loadTable()
        ->assertSee(__('snapshot_state.label.awaiting_signatures'));
});

it('splits records with an approved version into approved, signed and declined', function (): void {
    $organisation = OrganisationTestHelper::create();
    $create = static function (array $statuses) use ($organisation): AvgResponsibleProcessingRecord {
        $record = AvgResponsibleProcessingRecord::factory()
            ->recycle($organisation)
            ->create();
        $snapshot = Snapshot::factory()
            ->recycle($organisation)
            ->for($record, 'snapshotSource')
            ->create(['state' => Approved::class]);
        foreach ($statuses as $status) {
            SnapshotApproval::factory()
                ->for($snapshot)
                ->create(['status' => $status]);
        }

        return $record;
    };
    $signed = $create([SnapshotApprovalStatus::APPROVED]);
    $waiting = $create([SnapshotApprovalStatus::APPROVED, SnapshotApprovalStatus::UNKNOWN]);
    $notInvited = $create([]);
    $declined = $create([SnapshotApprovalStatus::APPROVED, SnapshotApprovalStatus::DECLINED]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->filterTable('latest_snapshot_state', ['states' => ['signed']])
        ->assertCanSeeTableRecords([$signed])
        ->assertCanNotSeeTableRecords([$waiting, $notInvited, $declined])
        ->filterTable('latest_snapshot_state', ['states' => [Approved::$name]])
        ->assertCanSeeTableRecords([$waiting, $notInvited])
        ->assertCanNotSeeTableRecords([$signed, $declined])
        ->filterTable('latest_snapshot_state', ['states' => ['declined']])
        ->assertCanSeeTableRecords([$declined])
        ->assertCanNotSeeTableRecords([$signed, $waiting, $notInvited]);
});

it('can filter on priority', function (): void {
    $organisation = OrganisationTestHelper::create();
    $high = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create(['priority' => ProcessingRecordPriority::HIGH]);
    $low = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create(['priority' => ProcessingRecordPriority::LOW]);
    $none = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create(['priority' => null]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->filterTable('priority', [ProcessingRecordPriority::HIGH->value])
        ->assertCanSeeTableRecords([$high])
        ->assertCanNotSeeTableRecords([$low, $none]);
});

it('shows the optional columns', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached(Document::factory()->recycle($organisation)->count(2))
        ->hasAttached(System::factory()->recycle($organisation)->state(['description' => 'Systeem A']))
        ->create(['geb_dpia_executed' => true]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->toggleAllTableColumns()
        ->assertTableColumnStateSet('documents_count', 2, $record)
        ->assertTableColumnStateSet('systems.description', ['Systeem A'], $record)
        ->assertTableColumnStateSet('geb_dpia_executed', true, $record);
});

it('shows the extra overview columns', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached(Tag::factory()->recycle($organisation)->state(['name' => 'Label A']))
        ->hasAttached(Responsible::factory()->recycle($organisation)->state(['name' => 'Verantwoordelijke A']))
        ->hasAttached(Processor::factory()->recycle($organisation)->state(['name' => 'Verwerker A']))
        ->hasAttached(DataBreachRecord::factory()->recycle($organisation)->count(3))
        ->create(['outside_eu' => true, 'decision_making' => true, 'public_from' => '2026-01-15']);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->toggleAllTableColumns()
        ->assertTableColumnStateSet('tags.name', ['Label A'], $record)
        ->assertTableColumnStateSet('responsibles.name', ['Verantwoordelijke A'], $record)
        ->assertTableColumnStateSet('processors.name', ['Verwerker A'], $record)
        ->assertTableColumnStateSet(
            'avgResponsibleProcessingRecordService.name',
            $record->avgResponsibleProcessingRecordService?->name,
            $record,
        )
        ->assertTableColumnStateSet('data_breach_records_count', 3, $record)
        ->assertTableColumnStateSet('outside_eu', true, $record)
        ->assertTableColumnStateSet('decision_making', true, $record)
        ->assertTableColumnFormattedStateSet('public_from', '15-01-2026', $record);
});

it('filters on yes or no fields', function (string $field): void {
    $organisation = OrganisationTestHelper::create();
    $yes = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create([$field => true]);
    $no = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create([$field => false]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->filterTable($field, true)
        ->assertCanSeeTableRecords([$yes])
        ->assertCanNotSeeTableRecords([$no])
        ->filterTable($field, false)
        ->assertCanSeeTableRecords([$no])
        ->assertCanNotSeeTableRecords([$yes]);
})->with(['geb_dpia_executed', 'outside_eu']);

it('shows and filters on the domain and department', function (): void {
    $organisation = OrganisationTestHelper::create();
    $domain = Domain::factory()
        ->recycle($organisation)
        ->create(['name' => 'Zorg']);
    $department = Department::factory()
        ->recycle($organisation)
        ->create(['name' => 'Centrum Infectieziektebestrijding']);
    $withBoth = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->for($domain)
        ->for($department)
        ->create();
    $withNone = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAvgResponsibleProcessingRecords::class)
        ->toggleAllTableColumns()
        ->assertTableColumnStateSet('domain.name', 'Zorg', $withBoth)
        ->assertTableColumnStateSet('department.name', 'Centrum Infectieziektebestrijding', $withBoth)
        ->filterTable('domain', [$domain->id->toString()])
        ->assertCanSeeTableRecords([$withBoth])
        ->assertCanNotSeeTableRecords([$withNone])
        ->resetTableFilters()
        ->filterTable('department', [$department->id->toString()])
        ->assertCanSeeTableRecords([$withBoth])
        ->assertCanNotSeeTableRecords([$withNone]);
});
