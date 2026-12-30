<?php

declare(strict_types=1);

use App\Enums\Authorization\Permission;
use App\Filament\Pages\Trash;
use App\Filament\Resources\SystemResource;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\ContactPerson;
use App\Models\DataBreachRecord;
use App\Models\Document;
use App\Models\Processor;
use App\Models\Receiver;
use App\Models\Responsible;
use App\Models\System;
use App\Models\Tag;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('cannot access the page without permission', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);

    $this->withFilamentSession($user, $organisation)
        ->withPermissions($user, [Permission::CORE_ENTITY_VIEW])
        ->get(sprintf('%s/trash', $organisation->slug))
        ->assertForbidden();
});

it('loads the page', function (): void {
    $organisation = OrganisationTestHelper::create();

    $this->asFilamentOrganisationUser($organisation)
        ->get(sprintf('%s/trash', $organisation->slug))
        ->assertOk()
        ->assertSee(__('general.trash'))
        ->assertSee(__('data_breach_record.model_plural'));
});

it('lists only the deleted records of the current organisation', function (): void {
    $organisation = OrganisationTestHelper::create();
    $deleted = AvgResponsibleProcessingRecord::factory()->recycle($organisation)->create();
    $deleted->delete();
    $notDeleted = AvgResponsibleProcessingRecord::factory()->recycle($organisation)->create();
    $otherOrganisationDeleted = AvgResponsibleProcessingRecord::factory()->create();
    $otherOrganisationDeleted->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Trash::class)
        ->assertCanSeeTableRecords([$deleted])
        ->assertCanNotSeeTableRecords([$notDeleted, $otherOrganisationDeleted]);
});

it('switches the table to another record type', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()->recycle($organisation)->create();
    $avgResponsibleProcessingRecord->delete();
    $dataBreachRecord = DataBreachRecord::factory()->recycle($organisation)->create();
    $dataBreachRecord->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Trash::class)
        ->set('activeTab', 'data_breach_record')
        ->assertCanSeeTableRecords([$dataBreachRecord]);
});

it('restores a deleted record', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()->recycle($organisation)->create();
    $avgResponsibleProcessingRecord->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Trash::class)
        ->callAction(TestAction::make('restore')->table($avgResponsibleProcessingRecord->getKey()->toString()));

    expect($avgResponsibleProcessingRecord->refresh()->trashed())->toBeFalse();
});

it('lists and restores a deleted management record', function (string $tab, string $model): void {
    $organisation = OrganisationTestHelper::create();
    $record = $model::factory()->recycle($organisation)->create();
    $record->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Trash::class)
        ->set('activeTab', $tab)
        ->assertCanSeeTableRecords([$record])
        ->callAction(TestAction::make('restore')->table($record->getKey()->toString()));

    expect($record->refresh()->trashed())->toBeFalse();
})->with([
    'system' => ['system', System::class],
    'processor' => ['processor', Processor::class],
    'receiver' => ['receiver', Receiver::class],
    'contact_person' => ['contact_person', ContactPerson::class],
    'responsible' => ['responsible', Responsible::class],
    'document' => ['document', Document::class],
    'tag' => ['tag', Tag::class],
]);

it('keeps the links of a restored system', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()->recycle($organisation)->create();
    $system = System::factory()->recycle($organisation)->create();
    $avgResponsibleProcessingRecord->systems()->attach($system);
    $system->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Trash::class)
        ->set('activeTab', 'system')
        ->callAction(TestAction::make('restore')->table($system->getKey()->toString()));

    expect($avgResponsibleProcessingRecord->systems()->pluck('id')->all())->toEqual([$system->id]);
});

it('names the record in the restore modal heading', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()->recycle($organisation)->create(['description' => 'Salarissysteem']);
    $system->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Trash::class)
        ->set('activeTab', 'system')
        ->mountAction(TestAction::make('restore')->table($system->getKey()->toString()))
        ->assertMountedActionModalSee('Salarissysteem herstellen');
});

it('links to the restored record in the notification', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()->recycle($organisation)->create();
    $system->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Trash::class)
        ->set('activeTab', 'system')
        ->callAction(TestAction::make('restore')->table($system->getKey()->toString()));

    Notification::assertNotified(
        Notification::make()
            ->success()
            ->title(__('general.restored_notification_title', ['name' => $system->description]))
            ->actions([
                Action::make('view')
                    ->label(__('filament-actions::view.single.label'))
                    ->url(SystemResource::getUrl('view', ['record' => $system]))
                    ->button(),
            ]),
    );
});

it('cannot access the page with delete permission but without view permission', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);

    $this->withFilamentSession($user, $organisation)
        ->withPermissions($user, [Permission::MANAGEMENT_DELETE])
        ->get(sprintf('%s/trash', $organisation->slug))
        ->assertForbidden();
});

it('responds with not found for a record type the user may not restore', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);

    $this->withFilamentSession($user, $organisation)
        ->withPermissions($user, [Permission::DOCUMENT_VIEW, Permission::DOCUMENT_DELETE])
        ->createLivewireTestable(Trash::class)
        ->set('activeTab', 'system')
        ->assertNotFound();
});

it('shows a placeholder name for a deleted system without description', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()->recycle($organisation)->create(['description' => null]);
    $system->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(Trash::class)
        ->set('activeTab', 'system')
        ->assertTableColumnStateSet('description', $system->getDisplayName(), $system);
});

it('only shows the record types the user may delete', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);

    $this->withFilamentSession($user, $organisation)
        ->withPermissions($user, [
            Permission::DATA_BREACH_RECORD_VIEW,
            Permission::DATA_BREACH_RECORD_DELETE,
            Permission::DOCUMENT_VIEW,
            Permission::DOCUMENT_DELETE,
        ])
        ->createLivewireTestable(Trash::class)
        ->assertSet('activeTab', 'data_breach_record')
        ->assertSee(__('data_breach_record.model_plural'))
        ->assertSee(__('document.model_plural'))
        ->assertDontSee(__('avg_responsible_processing_record.model_plural'))
        ->assertDontSee(__('system.model_plural'));
});
