<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;
use function array_fill_keys;

class AlgorithmRecordResourceForm
{
    public static function stepsForm(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                ProcessingRecordLayout::steps(self::getSteps(), self::getStepVisibility()),
            ]);
    }

    public static function onePageForm(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components(ProcessingRecordLayout::sections(self::getSteps(), self::getStepVisibility()));
    }

    /**
     * @return array<string, array<Component>>
     */
    private static function getSteps(): array
    {
        return [
            __('algorithm_record.step_processing_name') => AlgorithmRecordResourceFormSchemas::getProcessingName(),
            __('algorithm_record.step_impact') => AlgorithmRecordResourceFormSchemas::getImpact(),
            __('algorithm_record.step_responsible_use') => AlgorithmRecordResourceFormSchemas::getResponsibleUse(),
            __('algorithm_record.step_mechanics') => AlgorithmRecordResourceFormSchemas::getMechanics(),
            __('algorithm_record.step_meta') => AlgorithmRecordResourceFormSchemas::getMeta(),
            __('algorithm_record.step_validation') => AlgorithmRecordResourceFormSchemas::getValidation(),
            __('algorithm_record.step_attachments') => AlgorithmRecordResourceFormSchemas::getAttachments(),
        ];
    }

    /**
     * @return array<string, Closure>
     */
    private static function getStepVisibility(): array
    {
        return array_fill_keys([
            __('algorithm_record.step_responsible_use'),
            __('algorithm_record.step_mechanics'),
            __('algorithm_record.step_meta'),
            __('algorithm_record.step_attachments'),
        ], AlgorithmRecordResourceFormSchemas::isImpactful(...));
    }
}
