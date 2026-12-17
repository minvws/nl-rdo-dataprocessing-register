<?php

declare(strict_types=1);

use App\Enums\CoreEntityDataCollectionSource;
use App\Enums\Ministry;
use App\Enums\RegisterLayout;
use App\Filament\Resources\WpgProcessingRecordResource;
use App\Filament\Resources\WpgProcessingRecordResource\Pages\CreateWpgProcessingRecord;
use App\Models\Processor;
use App\Models\Wpg\WpgProcessingRecord;
use App\Models\Wpg\WpgProcessingRecordService;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('loads the create page with all layouts', function (RegisterLayout $registerLayout): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => $registerLayout]);

    $this->asFilamentUser($user)
        ->get(WpgProcessingRecordResource::getUrl('create'))
        ->assertSuccessful();
})->with(RegisterLayout::cases());

it('preselects the ministers of the organisation', function (): void {
    $organisation = OrganisationTestHelper::create([
        'responsible_ministries' => [Ministry::JENV, Ministry::EZK],
    ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(CreateWpgProcessingRecord::class)
        ->assertSchemaStateSet([
            'responsible_ministries' => [Ministry::JENV, Ministry::EZK],
        ]);
});

it('preselects no minister when the organisation has none', function (): void {
    $organisation = OrganisationTestHelper::create([
        'responsible_ministries' => null,
    ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(CreateWpgProcessingRecord::class)
        ->assertSchemaStateSet([
            'responsible_ministries' => [],
        ]);
});

it('can create an entry', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecordService = WpgProcessingRecordService::factory()
        ->recycle($organisation)
        ->create([
            'enabled' => true,
        ]);
    $name = fake()->uuid();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(CreateWpgProcessingRecord::class)
        ->fillForm([
            'data_collection_source' => CoreEntityDataCollectionSource::PRIMARY->value,
            'name' => $name,
            'responsible_ministries' => [Ministry::VWS->value, Ministry::JENV->value],
            'wpg_processing_record_service_id' => $wpgProcessingRecordService->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(WpgProcessingRecord::class, [
        'name' => $name,
        'responsible_ministries' => '["vws","jenv"]',
    ]);
});

it('can create an entry with involved persons and their data', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecordService = WpgProcessingRecordService::factory()
        ->recycle($organisation)
        ->create([
            'enabled' => true,
        ]);
    $retentionPeriod = fake()->sentence();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(CreateWpgProcessingRecord::class)
        ->fillForm([
            'data_collection_source' => CoreEntityDataCollectionSource::PRIMARY->value,
            'name' => fake()->uuid(),
            'wpg_processing_record_service_id' => $wpgProcessingRecordService->id,
            'stakeholders' => [
                [
                    'description' => 'Verdachten',
                    'criminal_law' => true,
                    'organisation_id' => $organisation->id->toString(),
                    'stakeholder_data_items' => [
                        [
                            'description' => 'Naam en adres',
                            'collection_purpose' => fake()->sentence(),
                            'retention_period' => $retentionPeriod,
                            'source_description' => fake()->sentence(),
                            'organisation_id' => $organisation->id->toString(),
                        ],
                    ],
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $wpgProcessingRecord = WpgProcessingRecord::query()->sole();
    $stakeholder = $wpgProcessingRecord->stakeholders->sole();

    expect($stakeholder->description)->toBe('Verdachten')
        ->and($stakeholder->criminal_law)->toBeTrue()
        ->and($stakeholder->stakeholderDataItems->sole()->retention_period)->toBe($retentionPeriod);
});

it('can choose an existing processor suggested in the create modal instead of creating a new one', function (): void {
    $organisation = OrganisationTestHelper::create();
    $processor = Processor::factory()
        ->recycle($organisation)
        ->create(['name' => 'Microsoft B.V.']);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(CreateWpgProcessingRecord::class)
        ->fillForm(['has_processors' => true])
        ->mountAction(TestAction::make('createOption')->schemaComponent('processors'))
        ->set('mountedActions.0.data.name', 'microsoft bv')
        ->assertActionExists(
            TestAction::make('useExisting')->schemaComponent('name'),
            static fn (Action $action): bool => $action->getLabel() === 'Microsoft B.V.',
        )
        ->callAction(TestAction::make('useExisting')->schemaComponent('name'), arguments: ['key' => $processor->id->toString()])
        ->assertActionNotMounted(TestAction::make('createOption')->schemaComponent('processors'))
        ->assertSchemaStateSet(['processors' => [$processor->id->toString()]]);

    $this->assertDatabaseCount(Processor::class, 1);
});
