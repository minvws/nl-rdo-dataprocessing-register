<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use App\Filament\TenantScoped;
use Filament\Tables\Filters\SelectFilter;

use function __;

class DomainFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'domain')
            ->label(__('domain.model_singular'))
            ->relationship('domain', 'name', TenantScoped::getAsClosure())
            ->searchable()
            ->multiple();
    }
}
