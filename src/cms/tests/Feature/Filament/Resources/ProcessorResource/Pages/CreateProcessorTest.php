<?php

declare(strict_types=1);

use App\Filament\Resources\ProcessorResource;
use App\Filament\Resources\ProcessorResource\Pages\CreateProcessor;
use App\Models\Organisation;
use App\Models\Processor;

it('loads the create page', function (): void {
    $this->asFilamentUser()
        ->get(ProcessorResource::getUrl('create'))
        ->assertSuccessful();
});

it('can create an entry', function (): void {
    $name = fake()->uuid();

    $this->asFilamentUser()
        ->createLivewireTestable(CreateProcessor::class)
        ->fillForm([
            'name' => $name,
            'email' => fake()->safeEmail(),
            'phone' => fake()->e164PhoneNumber(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(Processor::class, [
        'name' => $name,
    ]);
});

it('suggests existing processors with a similar name', function (): void {
    $organisation = Organisation::factory()->create();
    Processor::factory()
        ->for($organisation)
        ->create(['name' => 'Microsoft B.V.']);
    Processor::factory()
        ->for($organisation)
        ->create(['name' => 'KPN']);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(CreateProcessor::class)
        ->fillForm([
            'name' => 'microsoft bv',
        ])
        ->assertSee(__('processor.similar_names', ['names' => 'Microsoft B.V.']));
});

it('does not suggest processors of another organisation', function (): void {
    Processor::factory()
        ->create(['name' => 'Microsoft B.V.']);

    $this->asFilamentUser()
        ->createLivewireTestable(CreateProcessor::class)
        ->fillForm([
            'name' => 'Microsoft B.V.',
        ])
        ->assertDontSee(__('processor.similar_names', ['names' => 'Microsoft B.V.']));
});
