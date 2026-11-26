<?php

declare(strict_types=1);

use App\Enums\RegisterLayout;
use App\Filament\Resources\AlgorithmRecordResource;
use App\Filament\Resources\AlgorithmRecordResource\Pages\CreateAlgorithmRecord;
use App\Models\Algorithm\AlgorithmMetaSchema;
use App\Models\Algorithm\AlgorithmPublicationCategory;
use App\Models\Algorithm\AlgorithmRecord;
use App\Models\Algorithm\AlgorithmStatus;
use App\Models\Algorithm\AlgorithmTheme;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('loads the create page with all layouts', function (RegisterLayout $registerLayout): void {
    $user = UserTestHelper::create(['register_layout' => $registerLayout]);

    $this->asFilamentUser($user)
        ->get(AlgorithmRecordResource::getUrl('create'))
        ->assertSuccessful();
})->with(RegisterLayout::cases());

it('can create an entry', function (): void {
    $organisation = OrganisationTestHelper::create();
    $algorithmMetaSchema = AlgorithmMetaSchema::factory()
        ->recycle($organisation)
        ->create(['enabled' => true]);
    $algorithmPublicationCategory = AlgorithmPublicationCategory::factory()
        ->recycle($organisation)
        ->create(['enabled' => true]);
    $algorithmStatus = AlgorithmStatus::factory()
        ->recycle($organisation)
        ->create(['enabled' => true]);
    $algorithmTheme = AlgorithmTheme::factory()
        ->recycle($organisation)
        ->create(['enabled' => true]);
    $name = fake()->uuid();
    $metaDateOfDevelopment = fake()->date();
    $metaOwnerAlgorithm = fake()->name();
    $metaProductOwnerAlgorithm = fake()->name();
    $typeExplanation = fake()->sentence();
    $process = fake()->sentence();
    $processInfluence = fake()->sentence();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(CreateAlgorithmRecord::class)
        ->fillForm([
            'name' => $name,
            'algorithm_meta_schema_id' => $algorithmMetaSchema->id,
            'algorithm_publication_category_id' => $algorithmPublicationCategory->id,
            'algorithm_status_id' => $algorithmStatus->id,
            'algorithm_theme_id' => $algorithmTheme->id,
            'meta_date_of_development' => $metaDateOfDevelopment,
            'meta_owner_algorithm' => $metaOwnerAlgorithm,
            'meta_product_owner_algorithm' => $metaProductOwnerAlgorithm,
            'type_algorithm' => true,
            'type_ai_system' => false,
            'type_explanation' => $typeExplanation,
            'process' => $process,
            'process_influence' => $processInfluence,
            'impact_with_consequences' => true,
            'impact_more_algorithms_applied' => true,
            'impact_effect_on_outcome' => true,
            'impact_with_consequences_explanation' => 'toelichting',
            'risk_transparency_obligations' => '1',
            'risk_transparency_obligations_explanation' => 'toelichting',
            'risk_high_risk_ai_system' => '1',
            'risk_high_risk_ai_system_explanation' => 'toelichting',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(AlgorithmRecord::class, [
        'name' => $name,
        'meta_date_of_development' => $metaDateOfDevelopment,
        'meta_owner_algorithm' => $metaOwnerAlgorithm,
        'meta_product_owner_algorithm' => $metaProductOwnerAlgorithm,
        'type_algorithm' => true,
        'type_ai_system' => false,
        'type_explanation' => $typeExplanation,
        'process' => $process,
        'process_influence' => $processInfluence,
        'risk_high_risk_ai_system' => true,
        'risk_high_risk_ai_system_explanation' => 'toelichting',
    ]);
});

it('requires at least one algorithm type', function (bool $typeAlgorithm, bool $typeAiSystem, bool $hasError): void {
    $testable = $this->asFilamentUser()
        ->createLivewireTestable(CreateAlgorithmRecord::class)
        ->fillForm([
            'type_algorithm' => $typeAlgorithm,
            'type_ai_system' => $typeAiSystem,
        ])
        ->call('create');

    $hasError
        ? $testable->assertHasFormErrors(['type_algorithm' => 'accepted'])
        : $testable->assertHasNoFormErrors(['type_algorithm']);
})->with([
    'none' => [false, false, true],
    'algorithm' => [true, false, false],
    'ai system' => [false, true, false],
]);

it('requires the core fields', function (): void {
    $this->asFilamentUser()
        ->createLivewireTestable(CreateAlgorithmRecord::class)
        ->call('create')
        ->assertHasFormErrors([
            'name' => 'required',
            'algorithm_status_id' => 'required',
            'meta_owner_algorithm' => 'required',
            'meta_product_owner_algorithm' => 'required',
            'risk_high_risk_ai_system' => 'required',
            'risk_transparency_obligations' => 'required',
            'impact_with_consequences' => 'required',
            'impact_more_algorithms_applied' => 'required',
            'impact_effect_on_outcome' => 'required',
        ]);
});

it('only shows the optional blocks for an impactful algorithm', function (RegisterLayout $registerLayout): void {
    $user = UserTestHelper::create(['register_layout' => $registerLayout]);

    $this->asFilamentUser($user)
        ->createLivewireTestable(CreateAlgorithmRecord::class)
        ->assertFormFieldHidden('resp_goal_and_impact')
        ->assertFormFieldHidden('oper_data')
        ->assertFormFieldHidden('meta_lang')
        ->assertFormFieldHidden('document_id')
        ->assertFormFieldVisible('validation_answers_checked_by_product_owner')
        ->fillForm([
            'impact_with_consequences' => true,
            'impact_more_algorithms_applied' => true,
            'impact_effect_on_outcome' => true,
        ])
        ->assertFormFieldVisible('resp_goal_and_impact')
        ->assertFormFieldVisible('oper_data')
        ->assertFormFieldVisible('meta_lang')
        ->assertFormFieldVisible('document_id');
})->with(RegisterLayout::cases());
