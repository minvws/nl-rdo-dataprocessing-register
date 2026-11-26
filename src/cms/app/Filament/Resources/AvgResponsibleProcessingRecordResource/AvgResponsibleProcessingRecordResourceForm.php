<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgResponsibleProcessingRecordResource;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;

class AvgResponsibleProcessingRecordResourceForm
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
                'avg_responsible_processing_record.step_processing_name',
            ) => AvgResponsibleProcessingRecordResourceFormSchemas::getProcessingName(),
            __('avg_responsible_processing_record.step_responsible') => AvgResponsibleProcessingRecordResourceFormSchemas::getResponsible(),
            __('avg_responsible_processing_record.step_processor') => AvgResponsibleProcessingRecordResourceFormSchemas::getProcessor(),
            __('avg_responsible_processing_record.step_receiver') => AvgResponsibleProcessingRecordResourceFormSchemas::getReceiver(),
            __(
                'avg_responsible_processing_record.step_processing_goal',
            ) => AvgResponsibleProcessingRecordResourceFormSchemas::getProcessingGoal(),
            __(
                'avg_responsible_processing_record.step_stakeholder_data',
            ) => AvgResponsibleProcessingRecordResourceFormSchemas::getStakeholder(),
            __(
                'avg_responsible_processing_record.step_decision_making',
            ) => AvgResponsibleProcessingRecordResourceFormSchemas::getDecisionMaking(),
            __('avg_responsible_processing_record.step_system') => AvgResponsibleProcessingRecordResourceFormSchemas::getSystem(),
            __('avg_responsible_processing_record.step_security') => AvgResponsibleProcessingRecordResourceFormSchemas::getSecurity(),
            __('avg_responsible_processing_record.step_passthrough') => AvgResponsibleProcessingRecordResourceFormSchemas::getPassthrough(),
            __('avg_responsible_processing_record.step_geb_dpia') => AvgResponsibleProcessingRecordResourceFormSchemas::getGebDpia(),
            __(
                'avg_responsible_processing_record.step_contact_person',
            ) => AvgResponsibleProcessingRecordResourceFormSchemas::getContactPerson(),
            __('avg_responsible_processing_record.step_attachments') => AvgResponsibleProcessingRecordResourceFormSchemas::getAttachments(),
            __('avg_responsible_processing_record.step_remarks') => AvgResponsibleProcessingRecordResourceFormSchemas::getRemarks(),
            __('avg_responsible_processing_record.step_publish') => AvgResponsibleProcessingRecordResourceFormSchemas::getPublish(),
        ];
    }
}
