<?php

declare(strict_types=1);

namespace App\Filament\Resources\DataBreachRecord;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;

class DataBreachRecordResourceInfolist
{
    public static function stepsInfolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                ProcessingRecordLayout::steps(self::getSteps())
                    ->stepStatusFromForm(),
            ]);
    }

    public static function onePageInfolist(Schema $schema): Schema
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
            __('data_breach_record.step_name') => DataBreachRecordResourceInfolistSchemas::getName(),
            __('data_breach_record.step_responsible') => DataBreachRecordResourceInfolistSchemas::getResponsible(),
            __('data_breach_record.step_dates') => DataBreachRecordResourceInfolistSchemas::getDates(),
            __('data_breach_record.step_incident') => DataBreachRecordResourceInfolistSchemas::getIncident(),
            __('data_breach_record.step_processing_records') => DataBreachRecordResourceInfolistSchemas::getProcessingRecords(),
            __('data_breach_record.step_attachments') => DataBreachRecordResourceInfolistSchemas::getAttachments(),
        ];
    }
}
