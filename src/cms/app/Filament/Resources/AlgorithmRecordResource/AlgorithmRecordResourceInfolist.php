<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource;

use App\Filament\Forms\Components\ProcessingRecordLayout;
use App\Models\Algorithm\AlgorithmRecord;
use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;
use function array_fill_keys;

class AlgorithmRecordResourceInfolist
{
    public static function stepsInfolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                ProcessingRecordLayout::steps(self::getSteps(), self::getStepVisibility())
                    ->stepStatusFromForm(),
            ]);
    }

    public static function onePageInfolist(Schema $schema): Schema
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
            __('algorithm_record.step_processing_name') => AlgorithmRecordResourceInfolistSchemas::getProcessingName(),
            __('algorithm_record.step_impact') => AlgorithmRecordResourceInfolistSchemas::getImpact(),
            __('algorithm_record.step_responsible_use') => AlgorithmRecordResourceInfolistSchemas::getResponsibleUse(),
            __('algorithm_record.step_mechanics') => AlgorithmRecordResourceInfolistSchemas::getMechanics(),
            __('algorithm_record.step_meta') => AlgorithmRecordResourceInfolistSchemas::getMeta(),
            __('algorithm_record.step_validation') => AlgorithmRecordResourceInfolistSchemas::getValidation(),
            __('algorithm_record.step_attachments') => AlgorithmRecordResourceInfolistSchemas::getAttachments(),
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
        ], static fn (AlgorithmRecord $record): bool => $record->isImpactful());
    }
}
