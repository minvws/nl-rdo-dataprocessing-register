<?php

declare(strict_types=1);

namespace Filament\Actions;

use App\Enums\CoreEntityDataCollectionSource;
use App\Enums\YesNoUnknown;
use App\Filament\Actions\Exports\ExportColumn;
use App\Filament\Exports\AvgResponsibleProcessingRecordExporter;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Domain;
use App\Services\DateFormatService;
use Carbon\CarbonImmutable;
use Filament\Actions\Exports\Models\Export;
use Tests\Helpers\HtmlableLabel;

use function expect;
use function fake;
use function it;

it('can format boolean', function (bool $input, string $expectedOutput): void {
    $exportColumn = new ExportColumn(fake()->word());
    $output = $exportColumn->formatState($input);

    expect($output)
        ->toBe($expectedOutput);
})->with([
    [true, YesNoUnknown::YES->value],
    [false, YesNoUnknown::NO->value],
]);

it('can format date', function (): void {
    $date = CarbonImmutable::instance(fake()->dateTime());

    $exportColumn = new ExportColumn(fake()->word());
    $output = $exportColumn->formatState($date);

    expect($output)
        ->toBe($date->format(DateFormatService::FORMAT_DATE_TIME));
});

it('can format enum', function (): void {
    $enum = fake()->randomElement(YesNoUnknown::cases());

    $exportColumn = new ExportColumn(fake()->word());
    $output = $exportColumn->formatState($enum);

    expect($output)
        ->toBe($enum->value);
});

it('can format enum with a htmlable label', function (): void {
    $exportColumn = new ExportColumn(fake()->word());
    $output = $exportColumn->formatState(HtmlableLabel::EXAMPLE);

    expect($output)
        ->toBe('<strong>example</strong>');
});

it('can format enum that implements hasLabel', function (): void {
    $enum = fake()->randomElement(CoreEntityDataCollectionSource::cases());

    $exportColumn = new ExportColumn(fake()->word());
    $output = $exportColumn->formatState($enum);

    expect($output)
        ->toBe($enum->getLabel());
});

it('escapes values that spreadsheet software reads as a formula', function (): void {
    $domain = Domain::factory()->create(['name' => '=1+1']);
    $record = AvgResponsibleProcessingRecord::factory()
        ->for($domain)
        ->create(['name' => '@SUM(1)']);
    $exporter = new AvgResponsibleProcessingRecordExporter(new Export(), ['domain.name' => 'domain', 'name' => 'name'], []);

    expect($exporter($record))
        ->toBe(["'=1+1", "'@SUM(1)"]);
});
