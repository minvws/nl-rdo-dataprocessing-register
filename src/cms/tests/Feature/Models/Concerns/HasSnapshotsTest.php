<?php

declare(strict_types=1);

use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\ContactPerson;
use App\Models\Organisation;
use App\Models\Processor;
use App\Models\Receiver;
use App\Models\Responsible;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\InReview;
use App\Models\States\Snapshot\Obsolete;
use App\Models\System;
use App\ValueObjects\CalendarDate;
use Carbon\CarbonImmutable;

it('can load the related snapshot sources', function (): void {
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->create();
    $relatedSnapshotSources = $avgResponsibleProcessingRecord->getRelatedSnapshotSources();
    expect($relatedSnapshotSources->keys()->toArray())
        ->toBe([
            ContactPerson::class,
            Processor::class,
            Receiver::class,
            Responsible::class,
            System::class,
        ]);
});

it('can load with state on deleted snapshot sources', function (): void {
    $snapshotState = fake()->randomElement([
        Approved::class,
        Established::class,
        InReview::class,
    ]);

    $organisation = Organisation::factory()
        ->create();
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->recycle($organisation)
        ->create([
            'deleted_at' => fake()->dateTime(),
        ]);
    Snapshot::factory()
        ->recycle($organisation)
        ->for($avgResponsibleProcessingRecord, 'snapshotSource')
        ->create([
            'state' => $snapshotState,
        ]);

    $snapshotsWithState = $avgResponsibleProcessingRecord->getSnapshotsWithState($snapshotState);
    expect($snapshotsWithState)
        ->toHaveCount(1);
});

it('needs attention until the latest version is established and the review date has not passed', function (
    array $snapshotStates,
    ?string $reviewAt,
    bool $needsAttention,
): void {
    $avgResponsibleProcessingRecord = AvgResponsibleProcessingRecord::factory()
        ->create([
            'review_at' => $reviewAt === null ? null : CalendarDate::instance(new CarbonImmutable($reviewAt)),
        ]);
    foreach ($snapshotStates as $snapshotState) {
        Snapshot::factory()
            ->for($avgResponsibleProcessingRecord, 'snapshotSource')
            ->create(['state' => $snapshotState]);
    }

    expect(AvgResponsibleProcessingRecord::query()->scopes('needsAttention')->whereKey($avgResponsibleProcessingRecord->id)->exists())
        ->toBe($needsAttention);
})->with([
    'no versions' => [[], null, true],
    'established' => [[Established::class], null, false],
    'established and obsolete' => [[Obsolete::class, Established::class], null, false],
    'established with a newer version in review' => [[Established::class, InReview::class], null, true],
    'established with a newer version approved' => [[Established::class, Approved::class], null, true],
    'established with a review date ahead' => [[Established::class], '+1 month', false],
    'established with a review date today' => [[Established::class], 'today', false],
    'established with a review date passed' => [[Established::class], '-1 day', true],
]);

it('needs attention for a management entity without an established version', function (bool $established): void {
    $processor = Processor::factory()
        ->create();
    if ($established) {
        Snapshot::factory()
            ->for($processor, 'snapshotSource')
            ->create(['state' => Established::class]);
    }

    expect(Processor::query()->scopes('needsAttention')->whereKey($processor->id)->exists())
        ->toBe(!$established);
})->with([true, false]);
