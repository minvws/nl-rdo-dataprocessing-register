<?php

declare(strict_types=1);

use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\ViewAvgResponsibleProcessingRecord;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use Tests\Helpers\Model\OrganisationTestHelper;

it('asks for confirmation with the record name', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create(['name' => 'Salarisadministratie']);

    $testable = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewAvgResponsibleProcessingRecord::class, [
            'record' => $avgResponsibleProcessingRecord->getRouteKey(),
        ])
        ->mountAction('delete');

    $action = $testable->instance()->getMountedAction();
    expect($action?->getModalHeading())->toBe('Salarisadministratie verwijderen?')
        ->and($action?->getModalDescription())->toBe(__('general.delete_processing_record_confirm_description'));
});
