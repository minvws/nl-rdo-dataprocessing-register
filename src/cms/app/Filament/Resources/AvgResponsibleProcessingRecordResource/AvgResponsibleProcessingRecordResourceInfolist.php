<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgResponsibleProcessingRecordResource;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;

class AvgResponsibleProcessingRecordResourceInfolist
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
                'avg_responsible_processing_record.step_processing_name',
            ) => AvgResponsibleProcessingRecordResourceInfolistSchemas::getProcessingName(),
            __(
                'avg_responsible_processing_record.step_responsible',
            ) => AvgResponsibleProcessingRecordResourceInfolistSchemas::getResponsible(),
            __('avg_responsible_processing_record.step_processor') => AvgResponsibleProcessingRecordResourceInfolistSchemas::getProcessor(),
            __('avg_responsible_processing_record.step_receiver') => AvgResponsibleProcessingRecordResourceInfolistSchemas::getReceiver(),
            __(
                'avg_responsible_processing_record.step_processing_goal',
            ) => AvgResponsibleProcessingRecordResourceInfolistSchemas::getProcessingGoal(),
            __(
                'avg_responsible_processing_record.step_stakeholder_data',
            ) => AvgResponsibleProcessingRecordResourceInfolistSchemas::getStakeholder(),
            __(
                'avg_responsible_processing_record.step_decision_making',
            ) => AvgResponsibleProcessingRecordResourceInfolistSchemas::getDecisionMaking(),
            __('avg_responsible_processing_record.step_system') => AvgResponsibleProcessingRecordResourceInfolistSchemas::getSystem(),
            __('avg_responsible_processing_record.step_security') => AvgResponsibleProcessingRecordResourceInfolistSchemas::getSecurity(),
            __(
                'avg_responsible_processing_record.step_passthrough',
            ) => AvgResponsibleProcessingRecordResourceInfolistSchemas::getPassthrough(),
            __('avg_responsible_processing_record.step_geb_dpia') => AvgResponsibleProcessingRecordResourceInfolistSchemas::getGebDpia(),
            __(
                'avg_responsible_processing_record.step_contact_person',
            ) => AvgResponsibleProcessingRecordResourceInfolistSchemas::getContactPerson(),
            __(
                'avg_responsible_processing_record.step_attachments',
            ) => AvgResponsibleProcessingRecordResourceInfolistSchemas::getAttachments(),
            __('avg_responsible_processing_record.step_remarks') => AvgResponsibleProcessingRecordResourceInfolistSchemas::getRemarks(),
            __('avg_responsible_processing_record.step_publish') => AvgResponsibleProcessingRecordResourceInfolistSchemas::getPublish(),
        ];
    }
}
