<?php

declare(strict_types=1);

namespace App\Filament\Resources\DataBreachRecord;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;

class DataBreachRecordResourceForm
{
    public static function stepsForm(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                ProcessingRecordLayout::steps(self::getSteps()),
            ]);
    }

    public static function onePageForm(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components(ProcessingRecordLayout::sections(self::getSteps()));
    }

    /**
     * @return array<string, array<Component>>
     */
    private static function getSteps(): array
    {
        return [
            __('data_breach_record.step_name') => DataBreachRecordResourceFormSchemas::getName(),
            __('data_breach_record.step_responsible') => DataBreachRecordResourceFormSchemas::getResponsible(),
            __('data_breach_record.step_dates') => DataBreachRecordResourceFormSchemas::getDates(),
            __('data_breach_record.step_incident') => DataBreachRecordResourceFormSchemas::getIncident(),
            __('data_breach_record.step_processing_records') => DataBreachRecordResourceFormSchemas::getProcessingRecords(),
            __('data_breach_record.step_attachments') => DataBreachRecordResourceFormSchemas::getAttachments(),
        ];
    }
}
