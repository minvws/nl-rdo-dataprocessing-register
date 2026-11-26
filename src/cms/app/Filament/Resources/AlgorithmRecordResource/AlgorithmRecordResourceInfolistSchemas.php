<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource;

use App\Filament\Infolists\Components\CheckboxEntry;
use App\Filament\Infolists\Components\DateEntry;
use App\Filament\Infolists\Components\EntityNumberEntry;
use App\Filament\Infolists\Components\ParentSelectEntry;
use App\Filament\Infolists\Components\SelectMultipleEntry;
use App\Filament\Infolists\Components\TextareaEntry;
use App\Models\Algorithm\AlgorithmRecord;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

use function __;

class AlgorithmRecordResourceInfolistSchemas
{
    /**
     * @return array<Component>
     */
    public static function getProcessingName(): array
    {
        return [
            EntityNumberEntry::make(),
            TextEntry::make('name')
                ->label(__('general.name')),
            TextareaEntry::make('description')
                ->label(__('algorithm_record.description')),
            Section::make(__('algorithm_record.type'))
                ->columns(3)
                ->schema([
                    CheckboxEntry::make('type_algorithm')
                        ->label(__('algorithm_record.type_algorithm')),
                    CheckboxEntry::make('type_ai_system')
                        ->label(__('algorithm_record.type_ai_system')),
                    TextareaEntry::make('type_explanation')
                        ->label(__('algorithm_record.type_explanation'))
                        ->columnSpanFull(),
                ]),
            TextareaEntry::make('process')
                ->label(__('algorithm_record.process')),
            TextareaEntry::make('process_influence')
                ->label(__('algorithm_record.process_influence')),
            TextEntry::make('meta_owner_algorithm')
                ->label(__('algorithm_record.meta_owner_algorithm')),
            TextEntry::make('meta_product_owner_algorithm')
                ->label(__('algorithm_record.meta_product_owner_algorithm')),
            TextEntry::make('algorithmTheme.name')
                ->label(__('algorithm_record.theme')),
            TextEntry::make('algorithmStatus.name')
                ->label(__('algorithm_record.status')),
            DateEntry::make('start_date')
                ->label(__('algorithm_record.start_date')),
            DateEntry::make('end_date')
                ->label(__('algorithm_record.end_date')),
            Section::make(__('algorithm_record.contact'))
                ->columns(2)
                ->schema([
                    TextEntry::make('contact_data')
                        ->label(__('algorithm_record.contact_data')),
                    TextEntry::make('public_page_link')
                        ->label(__('algorithm_record.public_page_link')),
                ]),
            TextEntry::make('algorithmPublicationCategory.name')
                ->label(__('algorithm_record.publication_category')),
            ParentSelectEntry::make(),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getResponsibleUse(): array
    {
        return [
            TextareaEntry::make('resp_goal_and_impact')
                ->label(__('algorithm_record.resp_goal_and_impact')),
            TextareaEntry::make('resp_considerations')
                ->label(__('algorithm_record.resp_considerations')),
            TextareaEntry::make('resp_human_intervention')
                ->label(__('algorithm_record.resp_human_intervention')),
            TextareaEntry::make('resp_risk_analysis')
                ->label(__('algorithm_record.resp_risk_analysis')),
            TextareaEntry::make('resp_legal_base')
                ->label(__('algorithm_record.resp_legal_base')),
            TextEntry::make('resp_legal_base_link')
                ->label(__('algorithm_record.resp_legal_base_link')),
            TextEntry::make('resp_processor_registry_link')
                ->label(__('algorithm_record.resp_processor_registry_link')),
            TextareaEntry::make('resp_impact_tests')
                ->label(__('algorithm_record.resp_impact_tests')),
            TextareaEntry::make('resp_impact_test_links')
                ->label(__('algorithm_record.resp_impact_test_links')),
            TextareaEntry::make('resp_impact_tests_description')
                ->label(__('algorithm_record.resp_impact_tests_description')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getMechanics(): array
    {
        return [
            TextareaEntry::make('oper_data')
                ->label(__('algorithm_record.oper_data')),
            TextareaEntry::make('oper_links')
                ->label(__('algorithm_record.oper_links')),
            TextareaEntry::make('oper_technical_operation')
                ->label(__('algorithm_record.oper_technical_operation')),
            TextareaEntry::make('oper_supplier')
                ->label(__('algorithm_record.oper_supplier')),
            TextEntry::make('oper_source_code_link')
                ->label(__('algorithm_record.oper_source_code_link')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getMeta(): array
    {
        return [
            TextEntry::make('meta_lang')
                ->label(__('algorithm_record.meta_lang')),
            TextEntry::make('algorithmMetaSchema.name')
                ->label(__('algorithm_record.meta_schema')),
            TextEntry::make('meta_national_id')
                ->label(__('algorithm_record.meta_national_id')),
            TextEntry::make('meta_source_id')
                ->label(__('algorithm_record.meta_source_id')),
            TextareaEntry::make('meta_tags')
                ->label(__('algorithm_record.meta_tags')),
            TextEntry::make('source_link')
                ->label(__('algorithm_record.source_link')),
            DateEntry::make('meta_date_of_development')
                ->label(__('algorithm_record.meta_date_of_development')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getImpact(): array
    {
        return [
            Section::make(__('algorithm_record.risk_ai_system'))
                ->schema([
                    self::makeTextEntry('risk_high_risk_ai_system'),
                    TextareaEntry::make('risk_high_risk_ai_system_explanation')
                        ->label(__('algorithm_record.risk_high_risk_ai_system_explanation')),
                    self::makeTextEntry('risk_transparency_obligations'),
                    TextareaEntry::make('risk_transparency_obligations_explanation')
                        ->label(__('algorithm_record.risk_transparency_obligations_explanation')),
                ]),
            Section::make(__('algorithm_record.risk_algorithm'))
                ->schema([
                    self::makeTextEntry('impact_with_consequences'),
                    TextareaEntry::make('impact_with_consequences_explanation')
                        ->label(__('algorithm_record.impact_with_consequences_explanation')),
                    self::makeTextEntry('impact_more_algorithms_applied'),
                    TextareaEntry::make('impact_more_algorithms_applied_explanation')
                        ->label(__('algorithm_record.impact_more_algorithms_applied_explanation')),
                    self::makeTextEntry('impact_effect_on_outcome'),
                    TextareaEntry::make('impact_effect_on_outcome_explanation')
                        ->label(__('algorithm_record.impact_effect_on_outcome_explanation')),
                    TextEntry::make('impactful')
                        ->label(__('algorithm_record.impactful'))
                        ->state(static fn (AlgorithmRecord $record): string => $record->isImpactful()
                            ? __('general.yes')
                            : __('general.no')),
                ]),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getValidation(): array
    {
        return [
            self::makeTextEntry('validation_answers_checked_by_product_owner'),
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

    private static function makeTextEntry(string $name): TextEntry
    {
        return TextEntry::make($name)
            ->label(__('algorithm_record.' . $name))
            ->formatStateUsing(static fn (?bool $state): ?string => match ($state) {
                true => (string) __('general.yes'),
                false => (string) __('general.no'),
                null => null,
            });
    }
}
