<?php

declare(strict_types=1);

use App\Filament\Resources\AvgResponsibleProcessingRecordResource;
use App\Filament\Resources\ProcessorResource;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Established;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

it('counts the records that need attention in a gray badge', function (): void {
    $organisation = OrganisationTestHelper::create();
    $this->withFilamentSession(UserTestHelper::createForOrganisation($organisation), $organisation);

    AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $establishedRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create(['review_at' => null]);
    Snapshot::factory()
        ->for($establishedRecord, 'snapshotSource')
        ->recycle($organisation)
        ->create(['state' => Established::class]);

    expect(AvgResponsibleProcessingRecordResource::getNavigationBadge())
        ->toBe('1')
        ->and(AvgResponsibleProcessingRecordResource::getNavigationBadgeColor())
        ->toBe('gray');
});

it('shows no badge when nothing needs attention', function (): void {
    $organisation = OrganisationTestHelper::create();
    $this->withFilamentSession(UserTestHelper::createForOrganisation($organisation), $organisation);

    expect(ProcessorResource::getNavigationBadge())
        ->toBeNull();
});
