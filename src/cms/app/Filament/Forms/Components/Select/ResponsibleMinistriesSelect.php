<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components\Select;

use App\Enums\Ministry;
use App\Facades\Authentication;
use Filament\Forms\Components\Select;

use function __;

class ResponsibleMinistriesSelect extends Select
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'responsible_ministries')
            ->label(__('processing_record.responsible_ministries'))
            ->multiple()
            ->options(Ministry::class);
    }

    public static function makeWithOrganisationDefault(): static
    {
        return static::make()
            ->default(static fn (): array => Authentication::organisation()->responsible_ministries?->all() ?? []);
    }
}
