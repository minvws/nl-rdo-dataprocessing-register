<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource;

use App\Filament\Forms\Components\Select\SelectSingleWithLookup;
use App\Filament\Forms\Components\SelectMultipleWithLookup;
use App\Filament\Forms\Components\StepIntro;
use App\Filament\Forms\Components\TextInput\EntityNumber;
use App\Filament\Resources\AlgorithmRecordResource\Pages\EditAlgorithmRecord;
use App\Filament\Resources\DocumentResource\DocumentResourceForm;
use App\Models\Algorithm\AlgorithmMetaSchema;
use App\Models\Algorithm\AlgorithmPublicationCategory;
use App\Models\Algorithm\AlgorithmRecord;
use App\Models\Algorithm\AlgorithmStatus;
use App\Models\Algorithm\AlgorithmTheme;
use App\Models\Document;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use Livewire\Component as Livewire;

use function __;
use function array_values;

class AlgorithmRecordResourceFormSchemas
{
    /**
     * @return array<Component>
     */
    public static function getProcessingName(): array
    {
        return [
            StepIntro::make(__('information_blocks.algorithm_record.step_processing_name_info')),
            EntityNumber::make()
                ->label(__('algorithm_record.number')),
            TextInput::make('name')
                ->label(__('general.name'))
                ->helperText(__('algorithm_record.help_name'))
                ->required()
                ->maxLength(255),
            Textarea::make('description')
                ->label(__('algorithm_record.description')),
            Section::make(__('algorithm_record.type'))
                ->columns(3)
                ->schema([
                    Checkbox::make('type_algorithm')
                        ->label(__('algorithm_record.type_algorithm'))
                        ->accepted(static fn (Get $get): bool => $get('type_ai_system') !== true)
                        ->validationMessages(['accepted' => __('algorithm_record.type_required')]),
                    Checkbox::make('type_ai_system')
                        ->label(__('algorithm_record.type_ai_system')),
                    Textarea::make('type_explanation')
                        ->label(__('algorithm_record.type_explanation'))
                        ->helperText(__('algorithm_record.help_type_explanation'))
                        ->columnSpanFull(),
                ]),
            Textarea::make('process')
                ->label(__('algorithm_record.process'))
                ->helperText(__('algorithm_record.help_process')),
            Textarea::make('process_influence')
                ->label(__('algorithm_record.process_influence'))
                ->helperText(__('algorithm_record.help_process_influence')),
            TextInput::make('meta_owner_algorithm')
                ->label(__('algorithm_record.meta_owner_algorithm'))
                ->helperText(__('algorithm_record.help_meta_owner_algorithm'))
                ->required(),
            TextInput::make('meta_product_owner_algorithm')
                ->label(__('algorithm_record.meta_product_owner_algorithm'))
                ->helperText(__('algorithm_record.help_meta_product_owner_algorithm'))
                ->required(),
            SelectSingleWithLookup::makeWithDisabledOptions('algorithm_theme_id', 'algorithmTheme', AlgorithmTheme::class, 'name')
                ->label(__('algorithm_record.theme')),
            SelectSingleWithLookup::makeWithDisabledOptions('algorithm_status_id', 'algorithmStatus', AlgorithmStatus::class, 'name')
                ->label(__('algorithm_record.status')),
            DatePicker::make('start_date')
                ->label(__('algorithm_record.start_date')),
            DatePicker::make('end_date')
                ->label(__('algorithm_record.end_date')),
            Section::make(__('algorithm_record.contact'))
                ->columns(2)
                ->schema([
                    TextInput::make('contact_data')
                        ->label(__('algorithm_record.contact_data'))
                        ->helperText(__('algorithm_record.help_contact_data')),
                    TextInput::make('public_page_link')
                        ->label(__('algorithm_record.public_page_link'))
                        ->url(),
                ]),
            SelectSingleWithLookup::makeWithDisabledOptions(
                'algorithm_publication_category_id',
                'algorithmPublicationCategory',
                AlgorithmPublicationCategory::class,
                'name',
            )
                ->label(__('algorithm_record.publication_category')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getResponsibleUse(): array
    {
        return [
            StepIntro::make(__('information_blocks.algorithm_record.step_responsible_use_info')),
            Textarea::make('resp_goal_and_impact')
                ->label(__('algorithm_record.resp_goal_and_impact'))
                ->helperText(__('algorithm_record.help_resp_goal_and_impact')),
            Textarea::make('resp_considerations')
                ->label(__('algorithm_record.resp_considerations'))
                ->helperText(__('algorithm_record.help_resp_considerations')),
            Textarea::make('resp_human_intervention')
                ->label(__('algorithm_record.resp_human_intervention'))
                ->helperText(__('algorithm_record.help_resp_human_intervention')),
            Textarea::make('resp_risk_analysis')
                ->label(__('algorithm_record.resp_risk_analysis'))
                ->helperText(__('algorithm_record.help_resp_risk_analysis')),
            TextInput::make('resp_legal_base_title')
                ->label(__('algorithm_record.resp_legal_base_title')),
            Textarea::make('resp_legal_base')
                ->label(__('algorithm_record.resp_legal_base')),
            TextInput::make('resp_legal_base_link')
                ->label(__('algorithm_record.resp_legal_base_link'))
                ->url(),
            TextInput::make('resp_processor_registry_link')
                ->label(__('algorithm_record.resp_processor_registry_link'))
                ->url(),
            Textarea::make('resp_impact_tests')
                ->label(__('algorithm_record.resp_impact_tests'))
                ->helperText(__('algorithm_record.help_resp_impact_tests')),
            Textarea::make('resp_impact_test_links')
                ->label(__('algorithm_record.resp_impact_test_links')),
            Textarea::make('resp_impact_tests_description')
                ->label(__('algorithm_record.resp_impact_tests_description'))
                ->helperText(__('algorithm_record.help_resp_impact_tests_description')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getMechanics(): array
    {
        return [
            StepIntro::make(__('information_blocks.algorithm_record.step_mechanics_info')),
            TextInput::make('oper_data_title')
                ->label(__('algorithm_record.oper_data_title')),
            Textarea::make('oper_data')
                ->label(__('algorithm_record.oper_data'))
                ->helperText(__('algorithm_record.help_oper_data')),
            Textarea::make('oper_links')
                ->label(__('algorithm_record.oper_links')),
            Textarea::make('oper_technical_operation')
                ->label(__('algorithm_record.oper_technical_operation'))
                ->helperText(__('algorithm_record.help_oper_technical_operation')),
            Textarea::make('oper_supplier')
                ->label(__('algorithm_record.oper_supplier'))
                ->helperText(__('algorithm_record.help_oper_supplier')),
            TextInput::make('oper_source_code_link')
                ->label(__('algorithm_record.oper_source_code_link'))
                ->helperText(__('algorithm_record.help_oper_source_code_link'))
                ->url(),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getMeta(): array
    {
        return [
            StepIntro::make(__('information_blocks.algorithm_record.step_meta_info')),
            TextInput::make('meta_lang')
                ->label(__('algorithm_record.meta_lang'))
                ->helperText(__('algorithm_record.help_meta_lang')),
            SelectSingleWithLookup::makeWithDisabledOptions(
                'algorithm_meta_schema_id',
                'algorithmMetaSchema',
                AlgorithmMetaSchema::class,
                'name',
            )
                ->label(__('algorithm_record.meta_schema'))
                ->helperText(__('algorithm_record.help_meta_schema')),
            DatePicker::make('meta_date_of_development')
                ->label(__('algorithm_record.meta_date_of_development'))
                ->helperText(__('algorithm_record.help_meta_date_of_development')),
            TextInput::make('meta_national_id')
                ->label(__('algorithm_record.meta_national_id'))
                ->helperText(__('algorithm_record.help_meta_national_id')),
            TextInput::make('meta_source_id')
                ->label(__('algorithm_record.meta_source_id'))
                ->helperText(__('algorithm_record.help_meta_source_id')),
            Textarea::make('meta_tags')
                ->label(__('algorithm_record.meta_tags'))
                ->helperText(__('algorithm_record.help_meta_tags')),
            TextInput::make('source_link')
                ->label(__('algorithm_record.source_link'))
                ->helperText(__('algorithm_record.help_source_link'))
                ->url(),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getImpact(): array
    {
        return [
            StepIntro::make(__('information_blocks.algorithm_record.step_impact_info')),
            Section::make(__('algorithm_record.risk_ai_system'))
                ->schema([
                    self::makeRadio('risk_high_risk_ai_system')
                        ->required(),
                    Textarea::make('risk_high_risk_ai_system_explanation')
                        ->label(__('algorithm_record.risk_high_risk_ai_system_explanation')),
                    self::makeRadio('risk_transparency_obligations')
                        ->required(),
                    Textarea::make('risk_transparency_obligations_explanation')
                        ->label(__('algorithm_record.risk_transparency_obligations_explanation')),
                ]),
            Section::make(__('algorithm_record.risk_algorithm'))
                ->schema([
                    self::makeRadio('impact_with_consequences')
                        ->required()
                        ->afterStateUpdated(self::confirmNotImpactful(...)),
                    Textarea::make('impact_with_consequences_explanation')
                        ->label(__('algorithm_record.impact_with_consequences_explanation')),
                    self::makeRadio('impact_more_algorithms_applied')
                        ->required()
                        ->afterStateUpdated(self::confirmNotImpactful(...)),
                    Textarea::make('impact_more_algorithms_applied_explanation')
                        ->label(__('algorithm_record.impact_more_algorithms_applied_explanation')),
                    self::makeRadio('impact_effect_on_outcome')
                        ->required()
                        ->afterStateUpdated(self::confirmNotImpactful(...)),
                    Textarea::make('impact_effect_on_outcome_explanation')
                        ->label(__('algorithm_record.impact_effect_on_outcome_explanation')),

                    TextEntry::make('impactful')
                        ->label(__('algorithm_record.impactful'))
                        ->state(static fn (Get $get): string => self::isImpactful($get)
                            ? __('general.yes')
                            : __('general.no')),
                    TextEntry::make('impactvol_algorithm_message')
                        ->hiddenLabel()
                        ->state(new HtmlString(
                            '<div class="rounded-md bg-warning-50 p-4 text-sm font-medium text-warning-800">'
                            . __('algorithm_record.impact_algorithm_message')
                            . '</div>',
                        ))
                        ->visible(static fn (Get $get): bool => self::isImpactful($get)),
                ]),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getValidation(): array
    {
        return [
            self::makeRadio('validation_answers_checked_by_product_owner')
                ->helperText(__('algorithm_record.help_validation_answers_checked_by_product_owner')),
        ];
    }

    /**
     * @return array<Component>
     */
    public static function getAttachments(): array
    {
        return [
            SelectMultipleWithLookup::makeForRelationshipWithCreate(
                'document_id',
                'documents',
                Document::class,
                DocumentResourceForm::getSchema(),
                'name',
            )
                ->label(__('document.model_plural'))
                ->helperText(__('algorithm_record.help_documents')),
        ];
    }

    private static function makeRadio(string $name): Radio
    {
        return Radio::make($name)
            ->label(__('algorithm_record.' . $name))
            ->boolean(__('general.yes'), __('general.no'))
            ->live()
            ->nullable();
    }

    private static function confirmNotImpactful(Get $get, Radio $component, mixed $old, Livewire $livewire): void
    {
        $answers = [
            'impact_with_consequences' => $get('impact_with_consequences'),
            'impact_more_algorithms_applied' => $get('impact_more_algorithms_applied'),
            'impact_effect_on_outcome' => $get('impact_effect_on_outcome'),
        ];
        $answers[$component->getName()] = $old;
        $wasImpactful = AlgorithmRecord::impactAnswersAreAllYes(...array_values($answers));

        if ($livewire instanceof EditAlgorithmRecord && $wasImpactful && !self::isImpactful($get)) {
            $livewire->mountAction('confirmNotImpactful');
        }
    }

    public static function isImpactful(Get $get): bool
    {
        return AlgorithmRecord::impactAnswersAreAllYes(
            $get('impact_with_consequences'),
            $get('impact_more_algorithms_applied'),
            $get('impact_effect_on_outcome'),
        );
    }
}
