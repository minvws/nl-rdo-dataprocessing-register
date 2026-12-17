<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components\Select;

use App\Models\Domain;

use function __;

class DomainSelect
{
    public static function make(): SelectSingleWithLookup
    {
        return SelectSingleWithLookup::makeWithDisabledOptions('domain_id', 'domain', Domain::class, 'name')
            ->label(__('domain.model_singular'))
            ->required(false);
    }
}
