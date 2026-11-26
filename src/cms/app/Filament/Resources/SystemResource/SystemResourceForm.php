<?php

declare(strict_types=1);

namespace App\Filament\Resources\SystemResource;

use App\Facades\Authentication;
use App\Filament\Forms\Components\TextInputWithSimilarNames;
use App\Models\System;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

use function __;

class SystemResourceForm
{
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components(self::getSchema());
    }

    /**
     * @param Select|null $createOptionSelect the select this form creates an option for, when opened from a processing record
     *
     * @return array<Component>
     */
    public static function getSchema(?Select $createOptionSelect = null): array
    {
        return [
            TextInputWithSimilarNames::makeForModel('description', System::class, 'system', $createOptionSelect)
                ->label(__('system.description'))
                ->unique(ignoreRecord: true, modifyRuleUsing: static function (Unique $rule): void {
                    $rule->where('organisation_id', Authentication::organisation()->id->toString());
                })
                ->required()
                ->maxLength(255),
        ];
    }
}
