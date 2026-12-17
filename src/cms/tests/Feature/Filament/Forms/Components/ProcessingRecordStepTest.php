<?php

declare(strict_types=1);

use App\Enums\RegisterLayout;
use App\Filament\Forms\Components\ProcessingRecordStep;
use App\Filament\Forms\Components\Select\ParentSelect;
use App\Filament\Resources\AlgorithmRecordResource\Pages\EditAlgorithmRecord;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\EditAvgResponsibleProcessingRecord;
use App\Models\Algorithm\AlgorithmRecord;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

/**
 * A schema may hold actions next to its fields, those are not fields and are skipped.
 *
 * @param array<Component|Action> $schema
 */
function hasRequiredFieldsFilled(array $schema): Closure
{
    return static function (ParentSelect $field) use ($schema): bool {
        $step = ProcessingRecordStep::make('step')
            ->schema($schema)
            ->container($field->getContainer());

        return $step->hasRequiredFieldsFilled();
    };
}

it('skips actions when checking whether the required fields are filled', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditAvgResponsibleProcessingRecord::class, [
            'record' => $avgResponsibleProcessingRecord->getRouteKey(),
        ])
        ->assertFormFieldExists('parent_id', hasRequiredFieldsFilled([
            Action::make('action'),
            TextInput::make('input'),
        ]));
});

it('reports an unfilled required field next to an action', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditAvgResponsibleProcessingRecord::class, [
            'record' => $avgResponsibleProcessingRecord->getRouteKey(),
        ])
        ->assertFormFieldExists('parent_id', static function (ParentSelect $field): bool {
            return hasRequiredFieldsFilled([
                Action::make('action'),
                TextInput::make('input')->required(),
            ])($field) === false;
        });
});

it('shows the status of every step in the steps layout', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => RegisterLayout::STEPS]);
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentUser($user)
        ->get(AvgResponsibleProcessingRecordResource::getUrl('edit', ['record' => $avgResponsibleProcessingRecord]))
        ->assertSee(__('general.step_status.complete'))
        ->assertSee(__('general.step_status.empty'));
});

it('does not report the required fields of a repeater without items', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditAvgResponsibleProcessingRecord::class, [
            'record' => $avgResponsibleProcessingRecord->getRouteKey(),
        ])
        ->assertFormFieldExists('parent_id', hasRequiredFieldsFilled([
            Repeater::make('items')
                ->schema([
                    TextInput::make('name')->required(),
                ]),
        ]));
});

it('counts a required yes or no question answered with no as filled', function (): void {
    $organisation = OrganisationTestHelper::create();
    $algorithmRecord = AlgorithmRecord::factory()
        ->recycle($organisation)
        ->create(['risk_high_risk_ai_system' => false]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditAlgorithmRecord::class, [
            'record' => $algorithmRecord->getRouteKey(),
        ])
        ->assertFormFieldExists('risk_high_risk_ai_system', static function (Field $field): bool {
            $step = ProcessingRecordStep::make('step')
                ->schema([Radio::make('risk_high_risk_ai_system')->boolean()->required()])
                ->container($field->getContainer());

            return $step->hasRequiredFieldsFilled() && $step->hasAnyFieldFilled();
        });
});
