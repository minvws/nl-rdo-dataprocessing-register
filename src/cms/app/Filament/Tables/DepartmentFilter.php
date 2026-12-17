<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use App\Filament\TenantScoped;
use Filament\Tables\Filters\SelectFilter;

use function __;

class DepartmentFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'department')
            ->label(__('department.model_singular'))
            ->relationship('department', 'name', TenantScoped::getAsClosure())
            ->searchable()
            ->multiple();
    }
}
