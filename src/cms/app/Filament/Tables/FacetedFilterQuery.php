<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Webmozart\Assert\Assert;

class FacetedFilterQuery
{
    /**
     * @return Builder<Model>
     */
    public static function excluding(HasTable $livewire, string $filterName): Builder
    {
        $query = $livewire->getTable()->getQuery();
        Assert::isInstanceOf($query, Builder::class);
        Assert::propertyExists($livewire, 'tableFilters');
        Assert::methodExists($livewire, 'filterTableQuery');

        $tableFilters = $livewire->tableFilters;
        Assert::nullOrIsArray($tableFilters);
        $livewire->tableFilters = Arr::except($tableFilters ?? [], $filterName);

        try {
            $query = $livewire->filterTableQuery($query->clone());
        } finally {
            $livewire->tableFilters = $tableFilters;
        }

        Assert::isInstanceOf($query, Builder::class);

        return $query;
    }
}
