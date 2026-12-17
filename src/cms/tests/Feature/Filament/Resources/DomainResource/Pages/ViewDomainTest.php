<?php

declare(strict_types=1);

use App\Filament\Resources\DomainResource;
use App\Models\Domain;
use Tests\Helpers\Model\OrganisationTestHelper;

it('loads the view page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $domain = Domain::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->get(DomainResource::getUrl('view', ['record' => $domain]))
        ->assertSuccessful();
});
