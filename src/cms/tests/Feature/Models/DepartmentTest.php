<?php

declare(strict_types=1);

use App\Models\Avg\AvgProcessorProcessingRecord;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Department;
use App\Models\Wpg\WpgProcessingRecord;

it('has processing records of all three types', function (string $model, string $relation): void {
    $department = Department::factory()->create();
    $record = $model::factory()
        ->for($department)
        ->create();

    expect($department->{$relation}()->first()->id)
        ->toEqual($record->id);
})->with([
    [AvgResponsibleProcessingRecord::class, 'avgResponsibleProcessingRecords'],
    [AvgProcessorProcessingRecord::class, 'avgProcessorProcessingRecords'],
    [WpgProcessingRecord::class, 'wpgProcessingRecords'],
]);
