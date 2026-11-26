<?php

declare(strict_types=1);

use App\Enums\RegisterLayout;
use App\Filament\Resources\AlgorithmRecordResource;
use App\Filament\Resources\AlgorithmRecordResource\Pages\ViewAlgorithmRecord;
use App\Models\Algorithm\AlgorithmRecord;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('can load the page with all layouts', function (RegisterLayout $registerLayout): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => $registerLayout]);

    $algorithmRecord = AlgorithmRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentUser($user)
        ->get(AlgorithmRecordResource::getUrl('view', [
            'record' => $algorithmRecord,
        ]))
        ->assertSuccessful();
})->with(RegisterLayout::cases());

it('shows whether the algorithm is impactful', function (bool $impactful, string $expected): void {
    $organisation = OrganisationTestHelper::create();
    $algorithmRecord = AlgorithmRecord::factory()
        ->recycle($organisation)
        ->create([
            'impact_with_consequences' => true,
            'impact_more_algorithms_applied' => true,
            'impact_effect_on_outcome' => $impactful,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewAlgorithmRecord::class, ['record' => $algorithmRecord->getRouteKey()])
        ->assertSchemaStateSet(['impactful' => $expected]);
})->with([
    'impactful' => [true, 'Ja'],
    'not impactful' => [false, 'Nee'],
]);
