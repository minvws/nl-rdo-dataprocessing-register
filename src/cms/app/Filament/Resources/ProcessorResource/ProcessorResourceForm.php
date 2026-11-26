<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessorResource;

use App\Filament\Forms\Components\Repeater\AddressRepeater;
use App\Filament\Forms\Components\TextInputWithSimilarNames;
use App\Models\Processor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

use function __;

class ProcessorResourceForm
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
            TextInputWithSimilarNames::makeForModel('name', Processor::class, 'processor', $createOptionSelect)
                ->label(__('processor.name'))
                ->required()
                ->maxLength(255),
            TextInput::make('email')
                ->label(__('processor.email'))
                ->email()
                ->required()
                ->maxLength(255),
            TextInput::make('phone')
                ->label(__('processor.phone'))
                ->tel()
                ->required()
                ->maxLength(255),
            AddressRepeater::make()
                ->columnSpan(2),
        ];
    }
}
