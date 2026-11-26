<?php

declare(strict_types=1);

use App\Filament\Exports\WpgProcessingRecordExporter;
use Filament\Actions\Exports\ExportColumn;

it('exports each column under its own label', function (): void {
    $columns = collect(WpgProcessingRecordExporter::getColumns())
        ->mapWithKeys(static fn (ExportColumn $column): array => [$column->getName() => $column->getLabel()]);

    expect($columns->get('police_justice'))->toBe(__('wpg_processing_record.police_justice'))
        ->and($columns->get('police_sexual_life'))->toBe(__('wpg_processing_record.police_sexual_life'))
        ->and($columns->get('priority'))->toBe(__('processing_record.priority'));
});
