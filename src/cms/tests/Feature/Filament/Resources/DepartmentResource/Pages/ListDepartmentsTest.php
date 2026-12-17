<?php

declare(strict_types=1);

use App\Filament\Resources\DepartmentResource\Pages\ListDepartments;
use App\Models\Department;
use Tests\Helpers\Model\OrganisationTestHelper;

it('loads the list page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $departments = Department::factory()
        ->recycle($organisation)
        ->count(5)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListDepartments::class)
        ->assertCanSeeTableRecords($departments);
});
