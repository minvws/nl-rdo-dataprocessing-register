<?php

declare(strict_types=1);

use App\Filament\Resources\DomainResource;
use App\Filament\Resources\DomainResource\Pages\EditDomain;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Domain;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Tests\Helpers\Model\OrganisationTestHelper;
use Webmozart\Assert\Assert;

it('loads the edit page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $domain = Domain::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->get(DomainResource::getUrl('edit', ['record' => $domain]))
        ->assertSuccessful();
});

it('counts the linked records in a collapsed section', function (): void {
    $organisation = OrganisationTestHelper::create();
    $domain = Domain::factory()
        ->recycle($organisation)
        ->create();
    AvgResponsibleProcessingRecord::factory()
        ->count(2)
        ->recycle($organisation)
        ->for($domain)
        ->create();

    $page = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(EditDomain::class, [
            'record' => $domain->getRouteKey(),
        ])
        ->instance();
    Assert::isInstanceOf($page, EditDomain::class);

    $relatedSection = collect($page->getRelationManagersContentComponent()->container(Schema::make($page))->getChildComponents())
        ->whereInstanceOf(Section::class)
        ->first();
    Assert::isInstanceOf($relatedSection, Section::class);

    expect($relatedSection->isCollapsed())->toBeTrue()
        ->and(strip_tags((string) $relatedSection->getHeading()))
        ->toContain(__('general.related_records'))
        ->toMatch('/\\b2\\b/');
});
