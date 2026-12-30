<?php

declare(strict_types=1);

use App\Filament\RelationManagers\SystemRelationManager;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\EditAvgResponsibleProcessingRecord;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\ViewAvgResponsibleProcessingRecord;
use App\Filament\Resources\SystemResource;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\System;
use Filament\Actions\Testing\TestAction;
use Tests\Helpers\Model\OrganisationTestHelper;
use Webmozart\Assert\Assert;

it('loads the table', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()
        ->recycle($organisation)
        ->create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached($system)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(SystemRelationManager::class, [
            'ownerRecord' => $avgResponsibleProcessingRecord,
            'pageClass' => EditAvgResponsibleProcessingRecord::class,
        ])
        ->assertCanSeeTableRecords([$system]);
});

it('links the edit action to the edit page of the system', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()
        ->recycle($organisation)
        ->create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached($system)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(SystemRelationManager::class, [
            'ownerRecord' => $avgResponsibleProcessingRecord,
            'pageClass' => EditAvgResponsibleProcessingRecord::class,
        ])
        ->assertActionHasUrl(
            TestAction::make('edit')->table($system->getKey()->toString()),
            SystemResource::getUrl('edit', ['record' => $system]),
        );
});

it('shows all records without pagination on the edit page', function (string $pageClass, bool $paginated): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $relationManager = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(SystemRelationManager::class, [
            'ownerRecord' => $avgResponsibleProcessingRecord,
            'pageClass' => $pageClass,
        ])
        ->instance();
    Assert::isInstanceOf($relationManager, SystemRelationManager::class);

    expect($relationManager->getTable()->isPaginated())
        ->toBe($paginated);
})->with([
    [EditAvgResponsibleProcessingRecord::class, false],
    [ViewAvgResponsibleProcessingRecord::class, true],
]);
