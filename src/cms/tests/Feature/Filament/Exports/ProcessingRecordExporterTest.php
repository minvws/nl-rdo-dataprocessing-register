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

it('exports only the related records that have an established snapshot', function (): void {
    $organisation = OrganisationTestHelper::create();
    $this->asFilamentOrganisationUser($organisation);

    $establishedSystem = System::factory()
        ->recycle($organisation)
        ->has(Snapshot::factory()->recycle($organisation)->state(['state' => Established::class]), 'snapshots')
        ->create();
    $approvedSystem = System::factory()
        ->recycle($organisation)
        ->has(Snapshot::factory()->recycle($organisation)->state(['state' => Approved::class]), 'snapshots')
        ->create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->hasAttached([$establishedSystem, $approvedSystem], relationship: 'systems')
        ->create();

    $query = EloquentSerializeFacade::unserialize(
        EloquentSerializeFacade::serialize(AvgResponsibleProcessingRecordExporter::modifyQuery(AvgResponsibleProcessingRecord::query())),
    );

    expect($query->findOrFail($avgResponsibleProcessingRecord->id)->systems->modelKeys())
        ->toEqual([$establishedSystem->id]);
});
