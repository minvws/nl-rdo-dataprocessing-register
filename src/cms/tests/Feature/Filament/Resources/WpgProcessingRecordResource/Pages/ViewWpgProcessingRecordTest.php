<?php

declare(strict_types=1);

use App\Enums\RegisterLayout;
use App\Filament\Resources\WpgProcessingRecordResource;
use App\Models\Stakeholder;
use App\Models\StakeholderDataItem;
use App\Models\Wpg\WpgProcessingRecord;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('can load the page with all layouts', function (RegisterLayout $registerLayout): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => $registerLayout]);

    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentUser($user)
        ->get(WpgProcessingRecordResource::getUrl('view', ['record' => $wpgProcessingRecord]))
        ->assertSuccessful();
})->with(RegisterLayout::cases());

it('shows the involved persons with their retention period', function (RegisterLayout $registerLayout): void {
    $organisation = OrganisationTestHelper::create();
    $user = UserTestHelper::createForOrganisation($organisation, ['register_layout' => $registerLayout]);

    $wpgProcessingRecord = WpgProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $stakeholder = Stakeholder::factory()
        ->recycle($organisation)
        ->hasAttached($wpgProcessingRecord)
        ->create(['description' => 'Verdachten']);
    StakeholderDataItem::factory()
        ->recycle($organisation)
        ->hasAttached($stakeholder)
        ->create(['retention_period' => '5 jaar na afsluiten onderzoek']);

    $this->asFilamentUser($user)
        ->get(WpgProcessingRecordResource::getUrl('view', ['record' => $wpgProcessingRecord]))
        ->assertSuccessful()
        ->assertSee(__('wpg_processing_record.step_stakeholder_data'))
        ->assertSee('Verdachten')
        ->assertSee('5 jaar na afsluiten onderzoek');
})->with(RegisterLayout::cases());
