<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgProcessorProcessingRecordResource;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;

class AvgProcessorProcessingRecordResourceForm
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
            __(
                'avg_processor_processing_record.step_processing_name',
            ) => AvgProcessorProcessingRecordResourceFormSchemas::getProcessingName(),
            __('avg_processor_processing_record.step_responsible') => AvgProcessorProcessingRecordResourceFormSchemas::getResponsible(),
            __('avg_processor_processing_record.step_processor') => AvgProcessorProcessingRecordResourceFormSchemas::getProcessors(),
            __('avg_processor_processing_record.step_receiver') => AvgProcessorProcessingRecordResourceFormSchemas::getReceiver(),
            __(
                'avg_processor_processing_record.step_processing_goal',
            ) => AvgProcessorProcessingRecordResourceFormSchemas::getProcessingGoal(),
            __('avg_processor_processing_record.step_involved_data') => AvgProcessorProcessingRecordResourceFormSchemas::getInvolvedData(),
            __(
                'avg_processor_processing_record.step_decision_making',
            ) => AvgProcessorProcessingRecordResourceFormSchemas::getDecisionMaking(),
            __('avg_processor_processing_record.step_system') => AvgProcessorProcessingRecordResourceFormSchemas::getSystem(),
            __('avg_processor_processing_record.step_security') => AvgProcessorProcessingRecordResourceFormSchemas::getSecurity(),
            __('avg_processor_processing_record.step_passthrough') => AvgProcessorProcessingRecordResourceFormSchemas::getPassthrough(),
            __('avg_processor_processing_record.step_geb_pia') => AvgProcessorProcessingRecordResourceFormSchemas::getGebPia(),
            __(
                'avg_processor_processing_record.step_contact_person',
            ) => AvgProcessorProcessingRecordResourceFormSchemas::getContactPerson(),
            __('avg_processor_processing_record.step_attachments') => AvgProcessorProcessingRecordResourceFormSchemas::getAttachments(),
            __('avg_processor_processing_record.step_remarks') => AvgProcessorProcessingRecordResourceFormSchemas::getRemarks(),
        ];
    }
}
