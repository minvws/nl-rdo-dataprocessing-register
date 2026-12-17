<?php

declare(strict_types=1);

use App\Enums\Authorization\Permission;
use App\Filament\Resources\AlgorithmRecordResource\Pages\ViewAlgorithmRecord;
use App\Filament\Resources\AvgProcessorProcessingRecordResource\Pages\ViewAvgProcessorProcessingRecord;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\ViewAvgResponsibleProcessingRecord;
use App\Filament\Resources\ContactPersonResource\Pages\ViewContactPerson;
use App\Filament\Resources\DataBreachRecord\Pages\ViewDataBreachRecord;
use App\Filament\Resources\DocumentResource\Pages\ViewDocument;
use App\Filament\Resources\ProcessorResource\Pages\ViewProcessor;
use App\Filament\Resources\ReceiverResource\Pages\ViewReceiver;
use App\Filament\Resources\ResponsibleResource\Pages\ViewResponsible;
use App\Filament\Resources\SystemResource;
use App\Filament\Resources\SystemResource\Pages\ViewSystem;
use App\Filament\Resources\TagResource\Pages\ViewTag;
use App\Filament\Resources\WpgProcessingRecordResource\Pages\ViewWpgProcessingRecord;
use App\Models\Algorithm\AlgorithmRecord;
use App\Models\Avg\AvgProcessorProcessingRecord;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\ContactPerson;
use App\Models\DataBreachRecord;
use App\Models\Document;
use App\Models\Processor;
use App\Models\Receiver;
use App\Models\Responsible;
use App\Models\System;
use App\Models\Tag;
use App\Models\Wpg\WpgProcessingRecord;
use App\Services\DateFormatService;
use Filament\Actions\Testing\TestAction;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('shows a deleted record with only the restore action and a notice', function (string $page, string $model): void {
    $organisation = OrganisationTestHelper::create();
    $record = $model::factory()->recycle($organisation)->create();
    $record->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable($page, ['record' => $record->getRouteKey()])
        ->assertOk()
        ->assertSee(__('general.trashed_notice', ['date' => DateFormatService::toDateTime($record->deleted_at)]))
        ->assertActionVisible(TestAction::make('restore'))
        ->assertActionDoesNotExist(TestAction::make('edit'));
})->with([
    'avg responsible' => [ViewAvgResponsibleProcessingRecord::class, AvgResponsibleProcessingRecord::class],
    'avg processor' => [ViewAvgProcessorProcessingRecord::class, AvgProcessorProcessingRecord::class],
    'wpg' => [ViewWpgProcessingRecord::class, WpgProcessingRecord::class],
    'algorithm' => [ViewAlgorithmRecord::class, AlgorithmRecord::class],
    'data breach' => [ViewDataBreachRecord::class, DataBreachRecord::class],
    'system' => [ViewSystem::class, System::class],
    'processor' => [ViewProcessor::class, Processor::class],
    'receiver' => [ViewReceiver::class, Receiver::class],
    'contact person' => [ViewContactPerson::class, ContactPerson::class],
    'responsible' => [ViewResponsible::class, Responsible::class],
    'document' => [ViewDocument::class, Document::class],
    'tag' => [ViewTag::class, Tag::class],
]);

it('shows the normal actions and no notice for a record that is not deleted', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()->recycle($organisation)->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSystem::class, ['record' => $system->getRouteKey()])
        ->assertDontSee(__('general.trashed_notice', ['date' => '']))
        ->assertActionDoesNotExist(TestAction::make('restore'))
        ->assertActionExists(TestAction::make('edit'));
});

it('restores a deleted record from its view page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()->recycle($organisation)->create();
    $system->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewSystem::class, ['record' => $system->getRouteKey()])
        ->callAction(TestAction::make('restore'))
        ->assertNotified(__('general.restored_notification_title', ['name' => $system->description]))
        ->assertRedirect(SystemResource::getUrl('view', ['record' => $system]));

    expect($system->refresh()->trashed())->toBeFalse();
});

it('does not open the edit page of a deleted record', function (): void {
    $organisation = OrganisationTestHelper::create();
    $system = System::factory()->recycle($organisation)->create();
    $system->delete();

    $this->asFilamentOrganisationUser($organisation)
        ->get(SystemResource::getUrl('edit', ['record' => $system]))
        ->assertNotFound();
});

it('does not open a deleted record for a user who may not restore', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $system = System::factory()->recycle($organisation)->create();
    $system->delete();

    $this->withFilamentSession($user, $organisation)
        ->withPermissions($user, [Permission::MANAGEMENT_VIEW])
        ->get(SystemResource::getUrl('view', ['record' => $system]))
        ->assertNotFound();
});

it('lets a user restore a deleted record of a type they may delete', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation);
    $system = System::factory()->recycle($organisation)->create();
    $system->delete();

    $this->withFilamentSession($user, $organisation)
        ->withPermissions($user, [Permission::MANAGEMENT_VIEW, Permission::MANAGEMENT_DELETE])
        ->createLivewireTestable(ViewSystem::class, ['record' => $system->getRouteKey()])
        ->callAction(TestAction::make('restore'));

    expect($system->refresh()->trashed())->toBeFalse();
});
