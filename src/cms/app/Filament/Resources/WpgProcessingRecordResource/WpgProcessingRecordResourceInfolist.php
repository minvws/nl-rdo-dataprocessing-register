<?php

declare(strict_types=1);

namespace App\Filament\Resources\WpgProcessingRecordResource;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;

class WpgProcessingRecordResourceInfolist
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
            __('wpg_processing_record.step_processing_name') => WpgProcessingRecordResourceInfolistSchemas::getProcessingName(),
            __('wpg_processing_record.step_responsible') => WpgProcessingRecordResourceInfolistSchemas::getResponsible(),
            __('wpg_processing_record.step_processor') => WpgProcessingRecordResourceInfolistSchemas::getProcessor(),
            __('wpg_processing_record.step_receiver') => WpgProcessingRecordResourceInfolistSchemas::getReceiver(),
            __('wpg_processing_record.step_wpg_goal') => WpgProcessingRecordResourceInfolistSchemas::getProcessingGoal(),
            __('wpg_processing_record.step_categories_involved') => WpgProcessingRecordResourceInfolistSchemas::getCategoriesInvolved(),
            __('wpg_processing_record.step_stakeholder_data') => WpgProcessingRecordResourceInfolistSchemas::getStakeholder(),
            __('wpg_processing_record.step_special_police_data') => WpgProcessingRecordResourceInfolistSchemas::getSpecialPoliceData(),
            __('wpg_processing_record.step_decision_making') => WpgProcessingRecordResourceInfolistSchemas::getDecisionMaking(),
            __('wpg_processing_record.step_system_application') => WpgProcessingRecordResourceInfolistSchemas::getSystems(),
            __('wpg_processing_record.step_security') => WpgProcessingRecordResourceInfolistSchemas::getSecurity(),
            __('wpg_processing_record.step_geb_dpia') => WpgProcessingRecordResourceInfolistSchemas::getGebDpia(),
            __('wpg_processing_record.step_contact_person') => WpgProcessingRecordResourceInfolistSchemas::getContactPersons(),
            __('wpg_processing_record.step_attachments') => WpgProcessingRecordResourceInfolistSchemas::getAttachments(),
            __('wpg_processing_record.step_remarks') => WpgProcessingRecordResourceInfolistSchemas::getRemarks(),
        ];
    }
}
