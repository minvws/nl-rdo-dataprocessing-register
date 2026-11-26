<?php

declare(strict_types=1);

use App\Filament\Forms\Components\ProcessingRecordWizard;
use App\Filament\Forms\Components\Select\ParentSelect;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\EditAvgResponsibleProcessingRecord;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use Tests\Helpers\Model\OrganisationTestHelper;

it('reports an unknown step as empty', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditAvgResponsibleProcessingRecord::class, [
            'record' => $avgResponsibleProcessingRecord->getRouteKey(),
        ])
        ->assertFormFieldExists('parent_id', static function (ParentSelect $field): bool {
            $wizard = ProcessingRecordWizard::make()
                ->container($field->getContainer());

            return $wizard->getStepStatus(99) === 'empty';
        });
});
