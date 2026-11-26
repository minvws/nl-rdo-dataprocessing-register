<?php

declare(strict_types=1);

use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\CreateAvgResponsibleProcessingRecord;
use Filament\Actions\Testing\TestAction;
use Tests\Helpers\Model\OrganisationTestHelper;

it('asks for confirmation with the item label', function (?string $goal, string $expectedHeading): void {
    $organisation = OrganisationTestHelper::create();

    $testable = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(CreateAvgResponsibleProcessingRecord::class)
        ->fillForm([
            'avgGoals' => [
                'item-1' => ['goal' => $goal],
            ],
        ]);
    $testable->mountAction(TestAction::make('delete')->schemaComponent('avgGoals')->arguments(['item' => 'item-1']));

    $action = $testable->instance()->getMountedAction();
    expect($action?->getModalHeading())->toBe($expectedHeading)
        ->and($action?->getModalDescription())->toBe(__('general.repeater_delete_confirm_description'));
})->with([
    'with label' => ['Doel van de verwerking', 'Doel van de verwerking verwijderen?'],
    'without label' => [null, 'Onderdeel verwijderen?'],
]);
