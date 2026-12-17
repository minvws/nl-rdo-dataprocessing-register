<?php

declare(strict_types=1);

use App\Enums\Authorization\Role;
use App\Enums\RegisterLayout;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages\ViewAvgResponsibleProcessingRecord;
use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\InReview;
use App\Models\StaticWebsiteCheck;
use App\Models\StaticWebsiteSnapshotEntry;
use App\Models\User;
use App\Services\DateFormatService;
use Carbon\CarbonImmutable;
use Tests\Helpers\ConfigTestHelper;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('can load the page with all layouts', function (RegisterLayout $registerLayout): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => $registerLayout]);

    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentUser($user)
        ->get(AvgResponsibleProcessingRecordResource::getUrl('view', [
            'record' => $avgResponsibleProcessingRecord,
        ]))
        ->assertSuccessful();
})->with(RegisterLayout::cases());

it('shows the step title above each step', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => RegisterLayout::STEPS]);

    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentUser($user)
        ->get(AvgResponsibleProcessingRecordResource::getUrl('view', [
            'record' => $avgResponsibleProcessingRecord,
        ]))
        ->assertSeeHtml(__('avg_responsible_processing_record.step_responsible') . '</h2>');
});

it('shows the same step status as the edit page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => RegisterLayout::STEPS]);
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $getStepStatuses = static function (string $html): array {
        preg_match_all('/fi-fo-wizard-header-step-icon-ctn.*?<span class="sr-only">(.*?)<\/span>/s', $html, $matches);

        return $matches[1];
    };

    $this->asFilamentUser($user);
    $viewStatuses = $getStepStatuses($this->get(AvgResponsibleProcessingRecordResource::getUrl('view', [
        'record' => $avgResponsibleProcessingRecord,
    ]))->getContent());
    $editStatuses = $getStepStatuses($this->get(AvgResponsibleProcessingRecordResource::getUrl('edit', [
        'record' => $avgResponsibleProcessingRecord,
    ]))->getContent());

    expect($viewStatuses)
        ->toHaveCount(15)
        ->toBe($editStatuses)
        ->toContain(__('general.step_status.complete'));
});

it('lists the versions with a link to each version', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $established = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create(['state' => Established::class, 'version' => 1]);
    $inReview = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create(['state' => InReview::class, 'version' => 2]);

    $this->asFilamentOrganisationUser($organisation)
        ->get(AvgResponsibleProcessingRecordResource::getUrl('view', ['record' => $avgResponsibleProcessingRecord]))
        ->assertSuccessful()
        ->assertSeeInOrder([
            __('snapshot.model_plural'),
            ViewSnapshot::getUrl(['record' => $inReview]),
            __('snapshot.version_number', ['version' => 2]),
            ViewSnapshot::getUrl(['record' => $established]),
            __('snapshot.version_number', ['version' => 1]),
        ], false);
});

it('lets a user with only the fg role edit the fg remark', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = User::factory()
        ->hasAttached($organisation)
        ->hasOrganisationRole(Role::DATA_PROTECTION_OFFICIAL, $organisation)
        ->withValidOtpRegistration()
        ->create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->withFilamentSession($user, $organisation)
        ->get(AvgResponsibleProcessingRecordResource::getUrl('view', ['record' => $avgResponsibleProcessingRecord]))
        ->assertSuccessful()
        ->assertSee(__('general.fg_remarks_save'));
});

it('shows no actions menu to a user who has no actions', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = User::factory()
        ->hasAttached($organisation)
        ->hasOrganisationRole(Role::COUNSELOR, $organisation)
        ->withValidOtpRegistration()
        ->create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->withFilamentSession($user, $organisation)
        ->get(AvgResponsibleProcessingRecordResource::getUrl('view', ['record' => $avgResponsibleProcessingRecord]))
        ->assertSuccessful()
        ->assertDontSee(__('general.more_actions'));
});

it('can create the first snapshot', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->withValidState()
        ->create();

    expect($avgResponsibleProcessingRecord->snapshots->count())
        ->toBe(0);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewAvgResponsibleProcessingRecord::class, ['record' => $avgResponsibleProcessingRecord->id])
        ->callAction('snapshot_create_first')
        ->assertNotified(__('snapshot.created'))
        ->assertRedirect();

    expect($avgResponsibleProcessingRecord->refresh()->snapshots->count())
        ->toBe(1);
});

it('shows the link to the static-website page when the record is published', function (): void {
    $publishedAt = fake()->dateTimeBetween('-2 weeks', '-1 week', 'utc');

    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create([
            'public_from' => $publishedAt,
        ]);
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create([
            'state' => Established::class,
        ]);
    StaticWebsiteSnapshotEntry::factory()
        ->create([
            'last_static_website_check_id' => StaticWebsiteCheck::factory()->createForSnapshot($snapshot->id),
            'snapshot_id' => $snapshot->id,
            'end_date' => null,
        ]);
    $avgResponsibleProcessingRecord->refresh();

    $expectedPublishedAt = CarbonImmutable::instance($publishedAt)
        ->setTimezone(ConfigTestHelper::get('app.display_timezone'))
        ->format(DateFormatService::FORMAT_DATE);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewAvgResponsibleProcessingRecord::class, [
            'record' => $avgResponsibleProcessingRecord->getRouteKey(),
        ])
        ->assertSee(__('general.published_at', ['published_at' => $expectedPublishedAt]));
});

it('shows current state as not published', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewAvgResponsibleProcessingRecord::class, [
            'record' => $avgResponsibleProcessingRecord->getRouteKey(),
        ])
        ->assertSee(__('static_website.public_from_section.public_state_not_public'));
});

it('shows current state as scheduled for publication', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create(['public_from' => fake()->dateTimeBetween('+1 day', '+1 year')]);
    Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->withSnapshotData(['public_markdown' => fake()->sentence()])
        ->create(['state' => Established::class]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewAvgResponsibleProcessingRecord::class, [
            'record' => $avgResponsibleProcessingRecord->getRouteKey(),
        ])
        ->assertSee(__('static_website.public_from_section.public_state_scheduled'));
});

it('shows the data of the publications when the record is published', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create([
            'state' => Established::class,
        ]);
    $staticWebsiteCheck = StaticWebsiteCheck::factory()
        ->createForSnapshot($snapshot->id);
    StaticWebsiteSnapshotEntry::factory()
        ->create([
            'last_static_website_check_id' => $staticWebsiteCheck,
            'snapshot_id' => $snapshot->id,
            'start_date' => '2020-01-01 00:00:00',
            'end_date' => '2020-02-01 00:00:00',
        ]);
    StaticWebsiteSnapshotEntry::factory()
        ->create([
            'last_static_website_check_id' => $staticWebsiteCheck,
            'snapshot_id' => $snapshot->id,
            'start_date' => '2020-03-01 00:00:00',
            'end_date' => null,
        ]);

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ViewAvgResponsibleProcessingRecord::class, [
            'record' => $avgResponsibleProcessingRecord->getRouteKey(),
        ])
        ->assertSee(__('static_website.public_from_section.public_state_public'))
        ->assertSee(__('static_website.public_from_section.public_history_since', ['start' => '01-03-2020 01:00']))
        ->assertSee(__('static_website.public_from_section.public_history_from_to', [
            'start' => '1 januari 2020 01:00',
            'end' => '1 februari 2020 01:00',
        ]));
});
