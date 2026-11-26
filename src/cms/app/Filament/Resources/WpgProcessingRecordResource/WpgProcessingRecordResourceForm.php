<?php

declare(strict_types=1);

namespace App\Filament\Resources\WpgProcessingRecordResource;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;

class WpgProcessingRecordResourceForm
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
            __('wpg_processing_record.step_processing_name') => WpgProcessingRecordResourceFormSchemas::getProcessingName(),
            __('wpg_processing_record.step_responsible') => WpgProcessingRecordResourceFormSchemas::getResponsible(),
            __('wpg_processing_record.step_processor') => WpgProcessingRecordResourceFormSchemas::getProcessor(),
            __('wpg_processing_record.step_receiver') => WpgProcessingRecordResourceFormSchemas::getReceiver(),
            __('wpg_processing_record.step_wpg_goal') => WpgProcessingRecordResourceFormSchemas::getProcessingGoal(),
            __('wpg_processing_record.step_categories_involved') => WpgProcessingRecordResourceFormSchemas::getCategoriesInvolved(),
            __('wpg_processing_record.step_stakeholder_data') => WpgProcessingRecordResourceFormSchemas::getStakeholder(),
            __('wpg_processing_record.step_special_police_data') => WpgProcessingRecordResourceFormSchemas::getSpecialPoliceData(),
            __('wpg_processing_record.step_decision_making') => WpgProcessingRecordResourceFormSchemas::getDecisionMaking(),
            __('wpg_processing_record.step_system_application') => WpgProcessingRecordResourceFormSchemas::getSystems(),
            __('wpg_processing_record.step_security') => WpgProcessingRecordResourceFormSchemas::getSecurity(),
            __('wpg_processing_record.step_geb_dpia') => WpgProcessingRecordResourceFormSchemas::getGebDpia(),
            __('wpg_processing_record.step_contact_person') => WpgProcessingRecordResourceFormSchemas::getContactPersons(),
            __('wpg_processing_record.step_attachments') => WpgProcessingRecordResourceFormSchemas::getAttachments(),
            __('wpg_processing_record.step_remarks') => WpgProcessingRecordResourceFormSchemas::getRemarks(),
        ];
    }
}
