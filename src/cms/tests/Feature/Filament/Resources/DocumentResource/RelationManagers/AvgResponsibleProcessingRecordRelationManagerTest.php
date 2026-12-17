<?php

declare(strict_types=1);

use App\Filament\RelationManagers\AvgResponsibleProcessingRecordRelationManager;
use App\Filament\Resources\DocumentResource\Pages\EditDocument;
use App\Models\Document;
use Webmozart\Assert\Assert;

it('loads the table', function (): void {
    $document = Document::factory()
        ->withAvgResponsibleProcessingRecords()
        ->create();
    $document->refresh();

    $this->asFilamentOrganisationUser($document->organisation)
        ->createLivewireTestable(AvgResponsibleProcessingRecordRelationManager::class, [
            'ownerRecord' => $document,
            'pageClass' => EditDocument::class,
        ])
        ->assertCanSeeTableRecords($document->avgResponsibleProcessingRecords);
});

it('shows the table without filters', function (): void {
    $document = Document::factory()
        ->withAvgResponsibleProcessingRecords()
        ->create();

    $relationManager = $this->asFilamentUser()
        ->createLivewireTestable(AvgResponsibleProcessingRecordRelationManager::class, [
            'ownerRecord' => $document,
            'pageClass' => EditDocument::class,
        ])
        ->instance();
    Assert::isInstanceOf($relationManager, AvgResponsibleProcessingRecordRelationManager::class);

    expect($relationManager->getTable()->getFilters())->toBeEmpty();
});
