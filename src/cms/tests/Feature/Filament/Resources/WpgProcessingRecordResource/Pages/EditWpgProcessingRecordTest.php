<?php

declare(strict_types=1);

use App\Enums\RegisterLayout;
use App\Filament\RelationManagers\SnapshotsRelationManager;
use App\Filament\Resources\WpgProcessingRecordResource;
use App\Filament\Resources\WpgProcessingRecordResource\Pages\EditWpgProcessingRecord;
use App\Models\Department;
use App\Models\Domain;
use App\Models\EntityNumber;
use App\Models\Snapshot;
use App\Models\System;
use App\Models\Wpg\WpgProcessingRecord;
use App\Services\EntityNumberService;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;
use Webmozart\Assert\Assert;

it('loads the edit page with all layouts', function (RegisterLayout $registerLayout): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => $registerLayout]);

    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentUser($user)
        ->get(WpgProcessingRecordResource::getUrl('edit', ['record' => $wpgProcessingRecord]))
        ->assertSuccessful();
})->with(RegisterLayout::cases());

it('shows the help texts at the fields and an information button per step', function (RegisterLayout $registerLayout): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => $registerLayout]);

    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentUser($user)
        ->get(WpgProcessingRecordResource::getUrl('edit', ['record' => $wpgProcessingRecord]))
        ->assertSee(__('processing_record.help_name'))
        ->assertSee(__('general.more_information'))
        ->assertSee(__('information_blocks.wpg_processing_record.step_processor_info'))
        ->assertDontSee('Informatie over Naam Verwerking');
})->with(RegisterLayout::cases());

it('links the save button in the header to the form', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditWpgProcessingRecord::class, [
            'record' => $wpgProcessingRecord->getRouteKey(),
        ])
        ->assertSeeHtml('form="form"');
});

it('shows only the related tables that have records', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    Snapshot::factory()
        ->for($wpgProcessingRecord, 'snapshotSource')
        ->recycle($organisation)
        ->create();

    $page = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditWpgProcessingRecord::class, [
            'record' => $wpgProcessingRecord->getRouteKey(),
        ])
        ->instance();
    Assert::isInstanceOf($page, EditWpgProcessingRecord::class);

    $components = collect($page->getRelationManagersContentComponent()->container(Schema::make($page))->getChildComponents());
    $snapshotTable = $components->first(static fn (Component $component): bool => $component instanceof Livewire
        && $component->getComponent() === SnapshotsRelationManager::class);
    $relatedSection = $components->whereInstanceOf(Section::class)->first();
    Assert::isInstanceOf($snapshotTable, Livewire::class);
    Assert::isInstanceOf($relatedSection, Section::class);
    $relatedComponents = collect($relatedSection->getChildComponents());
    $emptyNotice = $relatedComponents->last();
    Assert::isInstanceOf($emptyNotice, Callout::class);

    expect($snapshotTable->getComponent())
        ->toBe(SnapshotsRelationManager::class)
        ->and($relatedComponents->whereInstanceOf(Livewire::class))
        ->toBeEmpty()
        ->and((string) $emptyNotice->getHeading())
        ->toContain(__('document.model_plural'));
});

it('counts the linked records next to the heading', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create(['has_systems' => true]);
    $wpgProcessingRecord->systems()->attach(System::factory()->count(2)->recycle($organisation)->create());
    Snapshot::factory()
        ->for($wpgProcessingRecord, 'snapshotSource')
        ->recycle($organisation)
        ->create();

    $page = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditWpgProcessingRecord::class, [
            'record' => $wpgProcessingRecord->getRouteKey(),
        ])
        ->instance();
    Assert::isInstanceOf($page, EditWpgProcessingRecord::class);

    $relatedSection = collect($page->getRelationManagersContentComponent()->container(Schema::make($page))->getChildComponents())
        ->whereInstanceOf(Section::class)
        ->first();
    Assert::isInstanceOf($relatedSection, Section::class);

    expect(strip_tags((string) $relatedSection->getHeading()))
        ->toContain(__('general.related_records'))
        ->toMatch('/\\b2\\b/');
});

it('can be saved', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create([
            'has_processors' => false,
            'article_17_a' => false,
            'third_parties' => false,
        ]);
    $name = fake()->uuid();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditWpgProcessingRecord::class, [
            'record' => $wpgProcessingRecord->getRouteKey(),
        ])
        ->fillForm([
            'name' => $name,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $wpgProcessingRecord->refresh();
    expect($wpgProcessingRecord->name)
        ->toBe($name);
});

it('cannot be saved if no articles selected in wpggoal', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create([
            'has_processors' => false,
            'article_17_a' => false,
            'third_parties' => false,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditWpgProcessingRecord::class, [
            'record' => $wpgProcessingRecord->getRouteKey(),
        ])
        ->fillForm([
            'wpgGoals' => [
                [
                    'description' => fake()->sentence(),
                    'article_2' => false,
                    'article_5' => false,
                    'article_8' => false,
                    'article_9' => false,
                    'article_10_1a' => false,
                    'article_10_1b' => false,
                    'article_10_1c' => false,
                    'article_12' => false,
                    'article_13_1' => false,
                    'article_13_2' => false,
                    'article_13_3' => false,
                    'explanation' => fake()->sentence(),
                ],
            ],
        ])
        ->call('save')
        ->assertHasFormErrors([
            'wpgGoals.0.article_2',
            'wpgGoals.0.article_5',
            'wpgGoals.0.article_8',
            'wpgGoals.0.article_9',
            'wpgGoals.0.article_10_1a',
            'wpgGoals.0.article_10_1b',
            'wpgGoals.0.article_10_1c',
            'wpgGoals.0.article_12',
            'wpgGoals.0.article_13_1',
            'wpgGoals.0.article_13_2',
            'wpgGoals.0.article_13_3',
        ]);
});

it('cant be saved if at least one article selected in wpggoal', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create([
            'has_processors' => false,
            'article_17_a' => false,
            'third_parties' => false,
        ]);

    // set default to all false
    $articles = [
        'article_2' => false,
        'article_5' => false,
        'article_8' => false,
        'article_9' => false,
        'article_10_1a' => false,
        'article_10_1b' => false,
        'article_10_1c' => false,
        'article_12' => false,
        'article_13_1' => false,
        'article_13_2' => false,
        'article_13_3' => false,
    ];

    // and set one random element to true
    $articles[array_rand($articles)] = true;

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditWpgProcessingRecord::class, [
            'record' => $wpgProcessingRecord->getRouteKey(),
        ])
        ->fillForm([
            'logic' => fake()->sentence(),
            'consequences' => fake()->sentence(),
            'wpgGoals' => [
                [
                    'description' => fake()->sentence(),
                    ...$articles,
                    'explanation' => fake()->sentence(),
                    'organisation_id' => $wpgProcessingRecord->organisation->id,
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('can be cloned', function (): void {
    $organisation = OrganisationTestHelper::create();
    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->withAllRelatedEntities()
        ->create();

    $entityNumber = EntityNumber::factory()
        ->create();

    $this->mock(EntityNumberService::class)
        ->shouldReceive('generate')
        ->once()
        ->andReturn($entityNumber);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditWpgProcessingRecord::class, [
            'record' => $wpgProcessingRecord->getRouteKey(),
        ])
        ->callAction('clone')
        ->assertRedirect();

    $wpgProcessingRecordClone = WpgProcessingRecord::query()
        ->where('entity_number_id', $entityNumber->id)
        ->firstOrFail();

    expect($wpgProcessingRecordClone->entity_number_id)->not()->toBe($wpgProcessingRecord->entity_number_id)
        ->and($wpgProcessingRecordClone->name)->toBe($wpgProcessingRecord->name)
        ->and($wpgProcessingRecordClone->public_from?->toJson())->toBe($wpgProcessingRecord->public_from?->toJson());

    expect($wpgProcessingRecordClone->fgRemark)->toBeNull();
    expect($wpgProcessingRecordClone->snapshots)->toBeEmpty();

    expect($wpgProcessingRecordClone->contactPersons->pluck('id')->toArray())
        ->toEqual($wpgProcessingRecord->contactPersons->pluck('id')->toArray());

    expect($wpgProcessingRecordClone->dataBreachRecords->pluck('id')->toArray())
        ->toBe($wpgProcessingRecord->dataBreachRecords->pluck('id')->toArray());

    expect($wpgProcessingRecordClone->documents->pluck('id')->toArray())
        ->toBe($wpgProcessingRecord->documents->pluck('id')->toArray());

    expect($wpgProcessingRecordClone->processors->pluck('id')->toArray())
        ->toEqual($wpgProcessingRecord->processors->pluck('id')->toArray());

    expect($wpgProcessingRecordClone->remarks->pluck('body')->toArray())
        ->toBe($wpgProcessingRecord->remarks->pluck('body')->toArray());

    expect($wpgProcessingRecordClone->responsibles->pluck('id')->toArray())
        ->toEqual($wpgProcessingRecord->responsibles->pluck('id')->toArray());

    expect($wpgProcessingRecordClone->stakeholders->pluck('id')->toArray())
        ->toEqual($wpgProcessingRecord->stakeholders->pluck('id')->toArray())
        ->not->toBeEmpty();

    expect($wpgProcessingRecordClone->systems->pluck('id')->toArray())
        ->toEqual($wpgProcessingRecord->systems->pluck('id')->toArray());

    expect($wpgProcessingRecordClone->wpgGoals->pluck('id')->toArray())
        ->toEqual($wpgProcessingRecord->wpgGoals->pluck('id')->toArray());
});

it('can set and clear the domain and department', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->withValidState()
        ->create();
    $domain = Domain::factory()
        ->recycle($organisation)
        ->create(['enabled' => true]);
    $department = Department::factory()
        ->recycle($organisation)
        ->create(['enabled' => true]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditWpgProcessingRecord::class, [
            'record' => $record->getRouteKey(),
        ])
        ->fillForm([
            'domain_id' => $domain->id->toString(),
            'department_id' => $department->id->toString(),
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->fillForm([
            'domain_id' => null,
            'department_id' => null,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $record->refresh();
    expect($record->domain_id)->toBeNull()
        ->and($record->department_id)->toBeNull();
});

it('saves the chosen domain and department', function (): void {
    $organisation = OrganisationTestHelper::create();
    $record = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->withValidState()
        ->create();
    $domain = Domain::factory()
        ->recycle($organisation)
        ->create(['enabled' => true]);
    $department = Department::factory()
        ->recycle($organisation)
        ->create(['enabled' => true]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditWpgProcessingRecord::class, [
            'record' => $record->getRouteKey(),
        ])
        ->fillForm([
            'domain_id' => $domain->id->toString(),
            'department_id' => $department->id->toString(),
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $record->refresh();
    expect($record->domain?->name)->toBe($domain->name)
        ->and($record->department?->name)->toBe($department->name);
});
