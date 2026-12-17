<?php

declare(strict_types=1);

use App\Filament\Resources\DepartmentResource;
use App\Models\Department;
use Tests\Helpers\Model\OrganisationTestHelper;

it('loads the view page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $department = Department::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->get(DepartmentResource::getUrl('view', ['record' => $department]))
        ->assertSuccessful();
});
