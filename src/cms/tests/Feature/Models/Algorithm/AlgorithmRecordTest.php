<?php

declare(strict_types=1);

namespace Tests\Feature\Models\Avg;

use App\Models\Algorithm\AlgorithmMetaSchema;
use App\Models\Algorithm\AlgorithmPublicationCategory;
use App\Models\Algorithm\AlgorithmRecord;
use App\Models\Algorithm\AlgorithmStatus;
use App\Models\Algorithm\AlgorithmTheme;

use function expect;
use function it;

it('can have algorithm themes', function (): void {
    $algorithmRecord = AlgorithmRecord::factory()->create();

    expect($algorithmRecord->algorithmTheme)->toBeInstanceOf(AlgorithmTheme::class)
        ->and($algorithmRecord->algorithmStatus)->toBeInstanceOf(AlgorithmStatus::class)
        ->and($algorithmRecord->algorithmPublicationCategory)->toBeInstanceOf(AlgorithmPublicationCategory::class)
        ->and($algorithmRecord->algorithmMetaSchema)->toBeInstanceOf(AlgorithmMetaSchema::class);
});

it(
    'is impactful only when all three impact answers are yes',
    function (?bool $withConsequences, ?bool $moreAlgorithmsApplied, ?bool $effectOnOutcome, bool $expected): void {
        $algorithmRecord = AlgorithmRecord::factory()->make([
            'impact_with_consequences' => $withConsequences,
            'impact_more_algorithms_applied' => $moreAlgorithmsApplied,
            'impact_effect_on_outcome' => $effectOnOutcome,
        ]);

        expect($algorithmRecord->isImpactful())->toBe($expected);
    },
)->with([
    'all yes' => [true, true, true, true],
    'one no' => [true, false, true, false],
    'one empty' => [true, true, null, false],
]);

it('reads form state answers as yes', function (): void {
    expect(AlgorithmRecord::impactAnswersAreAllYes('1', 1, true))->toBeTrue()
        ->and(AlgorithmRecord::impactAnswersAreAllYes('1', '0', '1'))->toBeFalse();
});
