<?php

declare(strict_types=1);

use App\Enums\Authorization\Role;
use App\Facades\Authorization;
use App\Filament\Widgets\FgRemarksWidget;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Principal;
use App\Services\AuthenticationService;
use App\Services\AuthorizationService;
use Tests\Helpers\ConfigTestHelper;
use Tests\Helpers\Model\OrganisationTestHelper;

it('shows the form field', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(FgRemarksWidget::class, ['record' => $avgResponsibleProcessingRecord])
        ->assertSee(__('general.fg_remarks'))
        ->assertSee(__('general.fg_remarks_visibility'))
        ->assertSee(__('general.fg_remarks_save'));
});

it('is collapsed when there are no remarks', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $widget = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(FgRemarksWidget::class, ['record' => $avgResponsibleProcessingRecord]);

    expect($widget->html())
        ->toMatch('/isCollapsed:\s+true/');
});

it('is expanded when there are remarks', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();
    $avgResponsibleProcessingRecord->fgRemark()->create(['body' => fake()->sentence()]);

    $widget = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(FgRemarksWidget::class, ['record' => $avgResponsibleProcessingRecord->refresh()]);

    expect($widget->html())
        ->toMatch('/isCollapsed:\s+false/');
});

it('cannot view without correct role', function (array $roles, bool $expectedResult): void {
    $this->mock(AuthenticationService::class)
        ->shouldReceive('principal')
        ->once()
        ->andReturn(new Principal($roles));

    expect(FgRemarksWidget::canView())
        ->toBe($expectedResult);
})->with([
    [[], false],
    [[Role::COUNSELOR], false],
    [[Role::DATA_PROTECTION_OFFICIAL], true],
    [[Role::COUNSELOR, Role::DATA_PROTECTION_OFFICIAL], true],
]);

it('handles submit', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    expect($avgResponsibleProcessingRecord->fgRemark)
        ->toBeNull();

    $body = fake()->sentence();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(FgRemarksWidget::class, ['record' => $avgResponsibleProcessingRecord])
        ->set('data', ['body' => $body])
        ->call('submit');

    $avgResponsibleProcessingRecord->refresh();

    expect($avgResponsibleProcessingRecord->fgRemark->body)
        ->toBe($body);
});

it('does not save when the permission is revoked after the widget was opened', function (): void {
    $organisation = OrganisationTestHelper::create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create();

    $widget = $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(FgRemarksWidget::class, ['record' => $avgResponsibleProcessingRecord]);

    ConfigTestHelper::set('permissions.roles_and_permissions', []);
    $this->app->forgetInstance(AuthorizationService::class);
    Authorization::clearResolvedInstances();

    $widget
        ->set('data', ['body' => fake()->sentence()])
        ->assertForbidden();

    expect($avgResponsibleProcessingRecord->refresh()->fgRemark)
        ->toBeNull();
});
