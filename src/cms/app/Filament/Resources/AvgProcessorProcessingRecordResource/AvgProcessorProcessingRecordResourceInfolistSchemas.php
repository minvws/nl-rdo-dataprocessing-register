<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgProcessorProcessingRecordResource;

use App\Filament\Infolists\Components\AvgGoalsRepeatableEntry;
use App\Filament\Infolists\Components\DateEntry;
use App\Filament\Infolists\Components\EntityNumberEntry;
use App\Filament\Infolists\Components\ImportNumberEntry;
use App\Filament\Infolists\Components\ParentSelectEntry;
use App\Filament\Infolists\Components\RemarksEntry;
use App\Filament\Infolists\Components\SelectMultipleEntry;
use App\Filament\Infolists\Components\StakeholdersRepeatableEntry;
use App\Filament\Infolists\Components\TextareaEntry;
use App\Filament\Infolists\Components\ToggleEntry;
use App\Filament\Infolists\Group\ProcessingRecordContactPersons;
use App\Filament\Infolists\InfolistHelper;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;

use function __;

class AvgProcessorProcessingRecordResourceInfolistSchemas
{
    /**
     * @return array<Component>
     */
    public static function getProcessingName(): array
    {
        return [
            Grid::make()
                ->schema([
                    EntityNumberEntry::make(),
                    ImportNumberEntry::make(),
                ]),
            TextEntry::make('name')
                ->label(__('processing_record.name')),
            TextEntry::make('data_collection_source')
                ->label(__('general.data_collection_source')),
            TextEntry::make('avgProcessorProcessingRecordService.name')
                ->label(__('avg_processor_processing_record_service.model_singular')),
            TextEntry::make('domain.name')
                ->label(__('domain.model_singular')),
            TextEntry::make('department.name')
                ->label(__('department.model_singular')),
            SelectMultipleEntry::make('tags.name')
                ->label(__('tag.model_plural')),
            DateEntry::make('review_at')
                ->label(__('general.review_at')),
            TextEntry::make('priority')
                ->label(__('processing_record.priority')),
            ParentSelectEntry::make(),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getResponsible(): array
    {
        return [
            SelectMultipleEntry::make('responsible_ministries')
                ->label(__('processing_record.responsible_ministries')),
            SelectMultipleEntry::make('responsibles.name')
                ->label(__('responsible.model_plural')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getProcessors(): array
    {
        return [
            ToggleEntry::make('has_processors')
                ->label(__('avg_processor_processing_record.has_subprocessors')),
            SelectMultipleEntry::make('processors.name')
                ->label(__('processor.model_plural'))
                ->visible(InfolistHelper::isFieldEnabled('has_processors')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getReceiver(): array
    {
        return [
            SelectMultipleEntry::make('receivers.description')
                ->label(__('receiver.model_plural')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getProcessingGoal(): array
    {
        return [
            ToggleEntry::make('has_goal')
                ->label(__('avg_processor_processing_record.has_goal')),
            AvgGoalsRepeatableEntry::make(),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getInvolvedData(): array
    {
        return [
            ToggleEntry::make('has_involved')
                ->label(__('avg_processor_processing_record.has_involved')),
            StakeholdersRepeatableEntry::make()
                ->visible(InfolistHelper::isFieldEnabled('has_involved')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getDecisionMaking(): array
    {
        return [
            ToggleEntry::make('decision_making')
                ->label(__('avg_processor_processing_record.decision_making')),
            Group::make()
                ->visible(InfolistHelper::isFieldEnabled('decision_making'))
                ->schema([
                    TextareaEntry::make('logic')
                        ->label(__('avg_processor_processing_record.logic')),
                    TextareaEntry::make('importance_consequences')
                        ->label(__('avg_processor_processing_record.importance_consequences')),
                ]),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getSystem(): array
    {
        return [
            ToggleEntry::make('has_systems')
                ->label(__('avg_processor_processing_record.has_systems')),
            SelectMultipleEntry::make('systems.description')
                ->visible(InfolistHelper::isFieldEnabled('has_systems')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getSecurity(): array
    {
        return [
            ToggleEntry::make('has_security')
                ->label(__('avg_processor_processing_record.has_security')),
            Group::make()
                ->visible(InfolistHelper::isFieldEnabled('has_security'))
                ->schema([
                    Section::make()
                        ->schema([
                            ToggleEntry::make('measures_implemented')
                                ->label(__('processor.measures_implemented')),
                            ToggleEntry::make('other_measures')
                                ->label(__('processor.other_measures')),
                            TextareaEntry::make('measures_description')
                                ->label(__('processor.measures_description')),
                        ]),

                    Section::make()
                        ->schema([
                            ToggleEntry::make('has_pseudonymization')
                                ->label(__('avg_processor_processing_record.has_pseudonymization')),
                            TextareaEntry::make('pseudonymization')
                                ->label(__('avg_processor_processing_record.pseudonymization'))
                                ->visible(InfolistHelper::isFieldEnabled('has_pseudonymization')),
                        ]),
                ]),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getPassthrough(): array
    {
        return [
            ToggleEntry::make('outside_eu')
                ->label(__('avg_processor_processing_record.outside_eu')),
            Group::make()
                ->visible(InfolistHelper::isFieldEnabled('outside_eu'))
                ->schema([
                    TextEntry::make('country')
                        ->label(__('general.country')),
                    TextEntry::make('country_other')
                        ->label(__('general.country_other')),
                    ToggleEntry::make('outside_eu_protection_level')
                        ->label(__('avg_processor_processing_record.outside_eu_protection_level')),
                    TextareaEntry::make('outside_eu_protection_level_description')
                        ->label(__('avg_processor_processing_record.outside_eu_protection_level_description'))
                        ->visible(InfolistHelper::isFieldDisabled('outside_eu_protection_level')),
                    TextareaEntry::make('outside_eu_description')
                        ->label(__('avg_processor_processing_record.outside_eu_description')),
                ]),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getGebPia(): array
    {
        return [
            ToggleEntry::make('geb_pia')
                ->label(__('avg_processor_processing_record.geb_pia')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getContactPerson(): array
    {
        return [
            ProcessingRecordContactPersons::makeGroup(),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getAttachments(): array
    {
        return [
            SelectMultipleEntry::make('documents.name')
                ->label(__('document.model_plural')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getRemarks(): array
    {
        return [
            RemarksEntry::make(),
        ];
    }
}
