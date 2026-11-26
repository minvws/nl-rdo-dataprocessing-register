<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgProcessorProcessingRecordResource;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;

class AvgProcessorProcessingRecordResourceInfolist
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
            __(
                'avg_processor_processing_record.step_processing_name',
            ) => AvgProcessorProcessingRecordResourceInfolistSchemas::getProcessingName(),
            __('avg_processor_processing_record.step_responsible') => AvgProcessorProcessingRecordResourceInfolistSchemas::getResponsible(),
            __('avg_processor_processing_record.step_processor') => AvgProcessorProcessingRecordResourceInfolistSchemas::getProcessors(),
            __('avg_processor_processing_record.step_receiver') => AvgProcessorProcessingRecordResourceInfolistSchemas::getReceiver(),
            __(
                'avg_processor_processing_record.step_processing_goal',
            ) => AvgProcessorProcessingRecordResourceInfolistSchemas::getProcessingGoal(),
            __(
                'avg_processor_processing_record.step_involved_data',
            ) => AvgProcessorProcessingRecordResourceInfolistSchemas::getInvolvedData(),
            __(
                'avg_processor_processing_record.step_decision_making',
            ) => AvgProcessorProcessingRecordResourceInfolistSchemas::getDecisionMaking(),
            __('avg_processor_processing_record.step_system') => AvgProcessorProcessingRecordResourceInfolistSchemas::getSystem(),
            __('avg_processor_processing_record.step_security') => AvgProcessorProcessingRecordResourceInfolistSchemas::getSecurity(),
            __('avg_processor_processing_record.step_passthrough') => AvgProcessorProcessingRecordResourceInfolistSchemas::getPassthrough(),
            __('avg_processor_processing_record.step_geb_pia') => AvgProcessorProcessingRecordResourceInfolistSchemas::getGebPia(),
            __(
                'avg_processor_processing_record.step_contact_person',
            ) => AvgProcessorProcessingRecordResourceInfolistSchemas::getContactPerson(),
            __('avg_processor_processing_record.step_attachments') => AvgProcessorProcessingRecordResourceInfolistSchemas::getAttachments(),
            __('avg_processor_processing_record.step_remarks') => AvgProcessorProcessingRecordResourceInfolistSchemas::getRemarks(),
        ];
    }
}
