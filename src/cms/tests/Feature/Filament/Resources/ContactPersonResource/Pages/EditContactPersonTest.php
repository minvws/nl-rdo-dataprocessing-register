<?php

declare(strict_types=1);

use App\Filament\RelationManagers\ContactPersonPositionRelationManager;
use App\Filament\Resources\ContactPersonResource;
use App\Filament\Resources\ContactPersonResource\Pages\EditContactPerson;
use App\Models\ContactPerson;
use App\Models\ContactPersonPosition;
use Tests\Helpers\Model\OrganisationTestHelper;
use Webmozart\Assert\Assert;

it('loads the form', function (): void {
    $organisation = OrganisationTestHelper::create();
    $contactPerson = ContactPerson::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->get(ContactPersonResource::getUrl('edit', ['record' => $contactPerson]))
        ->assertSuccessful();
});

it('shows the linked position of the contact person', function (): void {
    $organisation = OrganisationTestHelper::create();
    $contactPerson = ContactPerson::factory()
        ->recycle($organisation)
        ->create();
    $contactPersonPosition = $contactPerson->contactPersonPosition;
    Assert::isInstanceOf($contactPersonPosition, ContactPersonPosition::class);

    expect(ContactPersonPositionRelationManager::getBadge($contactPerson, EditContactPerson::class))->toBe('1');

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ContactPersonPositionRelationManager::class, [
            'ownerRecord' => $contactPerson,
            'pageClass' => EditContactPerson::class,
        ])
        ->assertCanSeeTableRecords([$contactPersonPosition]);
});
