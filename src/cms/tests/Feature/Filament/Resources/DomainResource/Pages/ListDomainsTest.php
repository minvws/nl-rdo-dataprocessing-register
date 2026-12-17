<?php

declare(strict_types=1);

use App\Filament\Resources\DomainResource\Pages\ListDomains;
use App\Models\Domain;
use Tests\Helpers\Model\OrganisationTestHelper;

it('loads the list page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $domains = Domain::factory()
        ->recycle($organisation)
        ->count(5)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListDomains::class)
        ->assertCanSeeTableRecords($domains);
});
