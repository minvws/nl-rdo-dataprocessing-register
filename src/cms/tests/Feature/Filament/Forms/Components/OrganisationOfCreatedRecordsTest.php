<?php

declare(strict_types=1);

use App\Enums\Authorization\Permission;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\EditAvgResponsibleProcessingRecord;
use App\Filament\Resources\WpgProcessingRecordResource\Pages\EditWpgProcessingRecord;
use App\Models\Avg\AvgGoal;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Domain;
use App\Models\Processor;
use App\Models\Stakeholder;
use App\Models\StakeholderDataItem;
use App\Models\Wpg\WpgGoal;
use App\Models\Wpg\WpgProcessingRecord;
use Filament\Actions\Testing\TestAction;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

beforeEach(function (): void {
    $this->organisation = OrganisationTestHelper::create();
    $this->otherOrganisation = OrganisationTestHelper::create();
    $this->asFilamentOrganisationUser($this->organisation);
});

it('stores new goals, stakeholders and data items in the current organisation', function (): void {
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($this->organisation)
        ->withValidState()
        ->create();
    $tampered = ['organisation_id' => $this->otherOrganisation->id->toString()];

    $this->createLivewireTestable(EditAvgResponsibleProcessingRecord::class, ['record' => $record->getRouteKey()])
        ->set(
            'data.avgGoals',
            ['new' => ['goal' => 'goal', 'avg_goal_legal_base' => 'Toestemming betrokkene', 'remarks' => 'remarks', ...$tampered]],
        )
        ->set('data.stakeholders', [
            'new' => [
                'description' => 'stakeholder',
                'stakeholder_data_items' => [
                    'new' => [
                        'description' => 'item',
                        'collection_purpose' => 'purpose',
                        'retention_period' => 'period',
                        'source_description' => 'source',
                        ...$tampered,
                    ]],
                ...$tampered,
            ]])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(AvgGoal::class, ['goal' => 'goal', 'organisation_id' => $this->organisation->id]);
    $this->assertDatabaseHas(Stakeholder::class, ['description' => 'stakeholder', 'organisation_id' => $this->organisation->id]);
    $this->assertDatabaseHas(StakeholderDataItem::class, ['description' => 'item', 'organisation_id' => $this->organisation->id]);
});

it('stores new wpg goals in the current organisation', function (): void {
    $record = WpgProcessingRecord::factory()
        ->recycle($this->organisation)
        ->withValidState()
        ->create();

    $this->createLivewireTestable(EditWpgProcessingRecord::class, ['record' => $record->getRouteKey()])
        ->set('data.wpgGoals', [
            'new' => [
                'description' => 'wpg goal',
                'article_2' => true,
                'explanation' => 'explanation',
                'organisation_id' => $this->otherOrganisation->id->toString(),
            ]])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(WpgGoal::class, ['description' => 'wpg goal', 'organisation_id' => $this->organisation->id]);
});

it('stores new select options in the current organisation', function (string $field, string $model, array $data): void {
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($this->organisation)
        ->withValidState()
        ->create(['has_processors' => true]);

    $this->createLivewireTestable(EditAvgResponsibleProcessingRecord::class, ['record' => $record->getRouteKey()])
        ->mountAction(TestAction::make('createOption')->schemaComponent($field))
        ->set('mountedActions.0.data', [...$data, 'organisation_id' => $this->otherOrganisation->id->toString()])
        ->call('callMountedAction')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas($model, ['name' => $data['name'], 'organisation_id' => $this->organisation->id]);
})->with([
    'domain' => ['domain_id', Domain::class, ['name' => 'new domain', 'enabled' => true]],
    'processor' => ['processors', Processor::class, ['name' => 'new processor', 'email' => 'processor@example.com', 'phone' => '0612345678']],
]);

it('only offers to create a domain with the permission to create lookup lists', function (array $permissions, bool $visible): void {
    $user = UserTestHelper::createForOrganisationWithPermissions($this->organisation, [
        Permission::CORE_ENTITY_VIEW,
        Permission::CORE_ENTITY_UPDATE,
        Permission::LOOKUP_LIST_VIEW,
        ...$permissions,
    ]);
    $record = AvgResponsibleProcessingRecord::factory()
        ->recycle($this->organisation)
        ->create();

    $action = TestAction::make('createOption')->schemaComponent('domain_id');
    $page = $this->withFilamentSession($user, $this->organisation)
        ->createLivewireTestable(EditAvgResponsibleProcessingRecord::class, ['record' => $record->getRouteKey()]);

    $visible ? $page->assertActionVisible($action) : $page->assertActionHidden($action);
})->with([
    'with permission' => [[Permission::LOOKUP_LIST_CREATE], true],
    'without permission' => [[], false],
]);
