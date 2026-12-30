<?php

declare(strict_types=1);

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Filament\Exports\AvgResponsibleProcessingRecordExporter;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use App\Models\System;
use Tests\Helpers\Model\OrganisationTestHelper;

it('exports related records that are not established with a note and skips empty values', function (): void {
    $organisation = OrganisationTestHelper::create();
    $this->asFilamentOrganisationUser($organisation);

    $establishedSystem = System::factory()
        ->recycle($organisation)
        ->has(Snapshot::factory()->recycle($organisation)->state(['state' => Established::class]), 'snapshots')
        ->create(['description' => 'Vastgesteld systeem']);
    $approvedSystem = System::factory()
        ->recycle($organisation)
        ->has(Snapshot::factory()->recycle($organisation)->state(['state' => Approved::class]), 'snapshots')
        ->create(['description' => 'Goedgekeurd systeem']);
    $systemWithoutDescription = System::factory()
        ->recycle($organisation)
        ->create(['description' => null]);
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached([$establishedSystem, $approvedSystem, $systemWithoutDescription], relationship: 'systems')
        ->create();

    $query = EloquentSerializeFacade::unserialize(
        EloquentSerializeFacade::serialize(AvgResponsibleProcessingRecordExporter::modifyQuery(AvgResponsibleProcessingRecord::query())),
    );

    $row = AvgResponsibleProcessingRecordExporter::test(['systems.description' => 'Systemen'])
        ->export($query->findOrFail($avgResponsibleProcessingRecord->id));

    expect($row)->toBe(['Vastgesteld systeem, Goedgekeurd systeem (nog niet vastgesteld)']);
});
