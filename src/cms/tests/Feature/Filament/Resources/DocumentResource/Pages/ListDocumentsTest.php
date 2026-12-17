<?php

declare(strict_types=1);

use App\Filament\Resources\DocumentResource\Pages\ListDocuments;
use App\Models\Document;
use App\Models\DocumentType;
use Tests\Helpers\FilamentTestHelper;
use Tests\Helpers\Model\OrganisationTestHelper;

it('loads the list page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $document = Document::factory()
        ->recycle($organisation)
        ->count(5)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListDocuments::class)
        ->assertCanSeeTableRecords($document);
});

it('only offers the document types of the organisation as filter options', function (): void {
    $organisation = OrganisationTestHelper::create();
    DocumentType::factory()
        ->recycle($organisation)
        ->create(['name' => 'Eigen documenttype']);
    DocumentType::factory()
        ->create(['name' => 'Documenttype van een andere organisatie']);

    $livewire = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListDocuments::class);

    expect(FilamentTestHelper::getTableFilterOptionLabels($livewire, 'type'))->toBe(['Eigen documenttype']);
});
