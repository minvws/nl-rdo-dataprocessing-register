<?php

declare(strict_types=1);

namespace App\Filament\Resources\DepartmentResource\Pages;

use App\Filament\Resources\DepartmentResource;
use App\Filament\Resources\Pages\ListLookupListRecords;

class ListDepartments extends ListLookupListRecords
{
    protected static string $resource = DepartmentResource::class;
}
