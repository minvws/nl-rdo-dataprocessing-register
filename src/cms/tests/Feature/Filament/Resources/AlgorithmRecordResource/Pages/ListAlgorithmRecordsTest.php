<?php

declare(strict_types=1);

use App\Enums\RegisterLayout;
use App\Filament\Resources\AlgorithmRecordResource\Pages\CreateAlgorithmRecord;
use App\Filament\Resources\AlgorithmRecordResource\Pages\ListAlgorithmRecords;
use App\Models\Algorithm\AlgorithmRecord;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('loads the list page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $algorithmRecords = AlgorithmRecord::factory()
        ->recycle($organisation)
        ->count(5)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAlgorithmRecords::class)
        ->assertCanSeeTableRecords($algorithmRecords);
});

it('shows status, type and risk assessment', function (): void {
    $organisation = OrganisationTestHelper::create();
    $algorithmRecord = AlgorithmRecord::factory()
        ->recycle($organisation)
        ->create([
            'type_algorithm' => true,
            'type_ai_system' => true,
            'impact_with_consequences' => true,
            'impact_more_algorithms_applied' => true,
            'impact_effect_on_outcome' => true,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAlgorithmRecords::class)
        ->assertTableColumnStateSet('algorithmStatus.name', $algorithmRecord->algorithmStatus?->name, $algorithmRecord)
        ->assertTableColumnStateSet('type', 'Algoritme, AI-systeem', $algorithmRecord)
        ->assertTableColumnStateSet('impactful', 'Impactvol', $algorithmRecord);
});

it('shows an empty status and type for an algorithm without them', function (): void {
    $organisation = OrganisationTestHelper::create();
    $algorithmRecord = AlgorithmRecord::factory()
        ->recycle($organisation)
        ->create([
            'algorithm_status_id' => null,
            'type_algorithm' => null,
            'type_ai_system' => null,
            'impact_with_consequences' => null,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAlgorithmRecords::class)
        ->assertTableColumnStateSet('algorithmStatus.name', null, $algorithmRecord)
        ->assertTableColumnStateSet('type', null, $algorithmRecord)
        ->assertTableColumnStateSet('impactful', 'Niet impactvol', $algorithmRecord);
});

it('loads the page with all layouts', function (RegisterLayout $registerLayout): void {
    $user = UserTestHelper::create(['register_layout' => $registerLayout]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(ListAlgorithmRecords::class)
        ->assertOk()
        ->assertActionHasUrl('create', CreateAlgorithmRecord::getUrl());
})->with(RegisterLayout::cases());

it('can export', function (): void {
    $organisation = OrganisationTestHelper::create();
    AlgorithmRecord::factory()
        ->recycle($organisation)
        ->create();

    AlgorithmRecord::factory()
        ->recycle($organisation)
        ->withSnapshots(1)
        ->create();

    $listPage = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAlgorithmRecords::class);

    $listPage->callAction('export');

    $this->restoreFilamentSession();

    $listPage->assertHasNoActionErrors()
        ->assertNotified();
});

it('does not offer the expired review status filter without a periodic review', function (): void {
    $organisation = OrganisationTestHelper::create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAlgorithmRecords::class)
        ->assertSee(__('snapshot_state.label.established'))
        ->assertDontSee(__('snapshot.review_expired'));
});

it('ignores the expired review status filter without a periodic review', function (): void {
    $organisation = OrganisationTestHelper::create();
    $algorithmRecords = AlgorithmRecord::factory()
        ->recycle($organisation)
        ->count(2)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAlgorithmRecords::class)
        ->filterTable('latest_snapshot_state', ['states' => ['review_expired']])
        ->assertCanSeeTableRecords($algorithmRecords)
        ->assertDontSee(__('snapshot.review_expired'));
});

it('ignores a status filter value that is not a list', function (): void {
    $organisation = OrganisationTestHelper::create();
    $algorithmRecords = AlgorithmRecord::factory()
        ->recycle($organisation)
        ->count(2)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListAlgorithmRecords::class)
        ->filterTable('latest_snapshot_state', ['states' => 'established'])
        ->assertCanSeeTableRecords($algorithmRecords);
});
