<?php

declare(strict_types=1);

namespace App\Filament\Resources\DomainResource\Pages;

use App\Filament\Resources\DomainResource;
use App\Filament\Resources\Pages\ListLookupListRecords;

class ListDomains extends ListLookupListRecords
{
    protected static string $resource = DomainResource::class;
}
