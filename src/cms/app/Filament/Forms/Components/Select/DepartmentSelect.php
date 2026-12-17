<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components\Select;

use App\Models\Department;

use function __;

class DepartmentSelect
{
    public static function make(): SelectSingleWithLookup
    {
        return SelectSingleWithLookup::makeWithDisabledOptions('department_id', 'department', Department::class, 'name')
            ->label(__('department.model_singular'))
            ->required(false);
    }
}
