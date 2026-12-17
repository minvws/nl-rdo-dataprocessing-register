<?php

declare(strict_types=1);

use App\Filament\Resources\DomainResource;
use App\Filament\Resources\DomainResource\Pages\CreateDomain;
use App\Models\Domain;

it('loads the create page', function (): void {
    $this->asFilamentUser()
        ->get(DomainResource::getUrl('create'))
        ->assertSuccessful();
});

it('can create an entry', function (): void {
    $name = fake()->uuid();

    $this->asFilamentUser()
        ->createLivewireTestable(CreateDomain::class)
        ->fillForm([
            'name' => $name,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(Domain::class, [
        'name' => $name,
    ]);
});
