<?php

declare(strict_types=1);

use App\Filament\Resources\ProcessorResource;
use App\Filament\Resources\ProcessorResource\Pages\EditProcessor;
use App\Models\Processor;
use Tests\Helpers\Model\OrganisationTestHelper;

it('loads the edit page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $processor = Processor::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->get(ProcessorResource::getUrl('edit', ['record' => $processor]))
        ->assertSuccessful();
});

it('does not suggest the processor itself as a similar processor', function (): void {
    $organisation = OrganisationTestHelper::create();
    $processor = Processor::factory()
        ->recycle($organisation)
        ->create(['name' => 'Microsoft B.V.']);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditProcessor::class, ['record' => $processor->id])
        ->assertDontSee(__('processor.similar_names', ['names' => 'Microsoft B.V.']));
});
