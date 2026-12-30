<?php

declare(strict_types=1);

namespace Tests\Feature\Listeners\Media;

use App\Events\StaticWebsite\BuildEvent;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Event;

use function expect;
use function fake;
use function it;

it('dispatches the build-event when needed if publishable is created', function (?CarbonInterface $publicFrom): void {
    Event::fake(BuildEvent::class);

    AvgResponsibleProcessingRecord::factory()->create([
        'public_from' => $publicFrom,
    ]);

    Event::assertNotDispatched(BuildEvent::class);
})->with([
    'public_from null' => [null],
    'public_from yesterday' => [CarbonImmutable::yesterday()],
    'public_from tomorrow' => [CarbonImmutable::tomorrow()],
]);

it('dispatches the build-event when needed if publishable is edited', function (
    ?CarbonInterface $oldPublicFrom,
    ?CarbonInterface $newPublicFrom,
    bool $expectedEvent,
): void {
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()->createQuietly([
        'public_from' => $oldPublicFrom,
    ]);

    Event::fake(BuildEvent::class);

    $avgResponsibleProcessingRecord->public_from = $newPublicFrom;
    $avgResponsibleProcessingRecord->save();

    Event::assertDispatchedTimes(BuildEvent::class, (int) $expectedEvent);
})->with([
    'old public_from null, new public_from null' => [null, null, false],
    'old public_from null, new public_from yesterday' => [null, CarbonImmutable::yesterday(), true],
    'old public_from null, new public_from tomorrow' => [null, CarbonImmutable::tomorrow(), false],
    'old public_from yesterday, new public_from null' => [CarbonImmutable::yesterday(), null, true],
    'old public_from yesterday, new public_from yesterday' => [CarbonImmutable::now()->subDays(3), CarbonImmutable::yesterday(), true],
    'old public_from yesterday, new public_from tomorrow' => [CarbonImmutable::yesterday(), CarbonImmutable::tomorrow(), true],
    'old public_from tomorrow, new public_from null' => [CarbonImmutable::tomorrow(), null, false],
    'old public_from tomorrow, new public_from yesterday' => [CarbonImmutable::tomorrow(), CarbonImmutable::yesterday(), true],
    'old public_from tomorrow, new public_from tomorrow' => [CarbonImmutable::tomorrow(), CarbonImmutable::now()->addDays(3), false],
]);

it('does not dispatch the build-event if publishable is edited without changing public_from', function (): void {
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()->createQuietly([
        'public_from' => CarbonImmutable::yesterday(),
    ]);

    Event::fake(BuildEvent::class);

    $avgResponsibleProcessingRecord->name = fake()->unique()->word();
    $avgResponsibleProcessingRecord->save();

    Event::assertNotDispatched(BuildEvent::class);
});

it('dispatches the build-event when needed if publishable is deleted', function (?CarbonInterface $publicFrom, bool $expectedEvent): void {
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()->createQuietly([
        'public_from' => $publicFrom,
    ]);

    Event::fake(BuildEvent::class);

    $avgResponsibleProcessingRecord->delete();

    Event::assertDispatchedTimes(BuildEvent::class, (int) $expectedEvent);
})->with([
    'public_from null' => [null, false],
    'public_from yesterday' => [CarbonImmutable::yesterday(), true],
    'public_from tomorrow' => [CarbonImmutable::tomorrow(), false],
]);

it('dispatches the build-event when needed if publishable is restored', function (?CarbonInterface $publicFrom, bool $expectedEvent): void {
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()->createQuietly([
        'public_from' => $publicFrom,
    ]);
    $avgResponsibleProcessingRecord->deleteQuietly();

    Event::fake(BuildEvent::class);

    $avgResponsibleProcessingRecord->restore();

    Event::assertDispatchedTimes(BuildEvent::class, (int) $expectedEvent);
})->with([
    'public_from null' => [null, false],
    'public_from yesterday' => [CarbonImmutable::yesterday(), true],
    'public_from tomorrow' => [CarbonImmutable::tomorrow(), false],
]);

it('is not published again when it is restored', function (): void {
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()->createQuietly([
        'public_from' => CarbonImmutable::yesterday(),
    ]);
    $avgResponsibleProcessingRecord->deleteQuietly();

    $avgResponsibleProcessingRecord->restore();

    expect($avgResponsibleProcessingRecord->refresh())
        ->public_from->toBeNull()
        ->trashed()->toBeFalse();
});
