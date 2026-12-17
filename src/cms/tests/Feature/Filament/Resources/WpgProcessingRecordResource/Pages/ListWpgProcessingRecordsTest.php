<?php

declare(strict_types=1);

use App\Enums\RegisterLayout;
use App\Filament\Resources\WpgProcessingRecordResource\Pages\CreateWpgProcessingRecord;
use App\Filament\Resources\WpgProcessingRecordResource\Pages\ListWpgProcessingRecords;
use App\Models\DataBreachRecord;
use App\Models\Department;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Processor;
use App\Models\Responsible;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Established;
use App\Models\System;
use App\Models\Tag;
use App\Models\Wpg\WpgProcessingRecord;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('loads the list page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecords = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->count(5)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListWpgProcessingRecords::class)
        ->assertCanSeeTableRecords($wpgProcessingRecords);
});

it('loads the page with all layouts', function (RegisterLayout $registerLayout): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => $registerLayout]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ListWpgProcessingRecords::class)
        ->assertOk()
        ->assertActionHasUrl('create', CreateWpgProcessingRecord::getUrl());
})->with(RegisterLayout::cases());

it('loads the list page with snapshot fields', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    Snapshot::factory()
        ->create([
            'snapshot_source_id' => $wpgProcessingRecord->id,
            'snapshot_source_type' => WpgProcessingRecord::class,
            'state' => Established::$name,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListWpgProcessingRecords::class)
        ->assertCanSeeTableRecords([$wpgProcessingRecord]);
});

it('loads the list page without snapshot fields', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListWpgProcessingRecords::class)
        ->assertCanSeeTableRecords([$wpgProcessingRecord]);
});

it('can export', function (): void {
    $organisation = OrganisationTestHelper::create();
    WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->withSnapshots(1)
        ->create();

    $listPage = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListWpgProcessingRecords::class);

    $listPage->callAction('export');

    $this->restoreFilamentSession();

    $listPage->assertHasNoActionErrors()
        ->assertNotified();
});

it('shows the optional columns', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached(Document::factory()->recycle($organisation)->count(2))
        ->hasAttached(System::factory()->recycle($organisation)->state(['description' => 'Systeem A']))
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListWpgProcessingRecords::class)
        ->toggleAllTableColumns()
        ->assertTableColumnStateSet('documents_count', 2, $record)
        ->assertTableColumnStateSet('systems.description', ['Systeem A'], $record);
});

it('shows the extra overview columns', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached(Tag::factory()->recycle($organisation)->state(['name' => 'Label A']))
        ->hasAttached(Responsible::factory()->recycle($organisation)->state(['name' => 'Verantwoordelijke A']))
        ->hasAttached(Processor::factory()->recycle($organisation)->state(['name' => 'Verwerker A']))
        ->hasAttached(DataBreachRecord::factory()->recycle($organisation)->count(3))
        ->create(['geb_pia' => true, 'decision_making' => true]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListWpgProcessingRecords::class)
        ->toggleAllTableColumns()
        ->assertTableColumnStateSet('tags.name', ['Label A'], $record)
        ->assertTableColumnStateSet('responsibles.name', ['Verantwoordelijke A'], $record)
        ->assertTableColumnStateSet('processors.name', ['Verwerker A'], $record)
        ->assertTableColumnStateSet('wpgProcessingRecordService.name', $record->wpgProcessingRecordService?->name, $record)
        ->assertTableColumnStateSet('data_breach_records_count', 3, $record)
        ->assertTableColumnStateSet('geb_pia', true, $record)
        ->assertTableColumnStateSet('decision_making', true, $record);
});

it('filters on yes or no fields', function (string $field): void {
    $organisation = OrganisationTestHelper::create();
    $yes = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create([$field => true]);
    $no = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create([$field => false]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListWpgProcessingRecords::class)
        ->filterTable($field, true)
        ->assertCanSeeTableRecords([$yes])
        ->assertCanNotSeeTableRecords([$no])
        ->filterTable($field, false)
        ->assertCanSeeTableRecords([$no])
        ->assertCanNotSeeTableRecords([$yes]);
})->with(['geb_pia']);

it('shows and filters on the domain and department', function (): void {
    $organisation = OrganisationTestHelper::create();
    $domain = Domain::factory()
        ->recycle($organisation)
        ->create(['name' => 'Zorg']);
    $department = Department::factory()
        ->recycle($organisation)
        ->create(['name' => 'Centrum Infectieziektebestrijding']);
    $withBoth = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->for($domain)
        ->for($department)
        ->create();
    $withNone = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListWpgProcessingRecords::class)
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
