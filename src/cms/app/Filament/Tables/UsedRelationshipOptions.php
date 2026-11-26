<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use App\Models\Scopes\TenantScope;
use Closure;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Webmozart\Assert\Assert;

class UsedRelationshipOptions
{
    private static bool $isNarrowing = false;

    public static function getAsClosure(string $relationship, string $filterName): Closure
    {
        return static function (Builder $query, HasTable $livewire) use ($relationship, $filterName): void {
            $query->withGlobalScope('tenant', new TenantScope());

            if (self::$isNarrowing) {
                return;
            }

            self::$isNarrowing = true;

            try {
                $query->whereIn($query->getModel()->getQualifiedKeyName(), self::getUsedKeys($livewire, $relationship, $filterName));
            } finally {
                self::$isNarrowing = false;
            }
        };
    }

    private static function getUsedKeys(HasTable $livewire, string $relationship, string $filterName): QueryBuilder
    {
        $tableQuery = FacetedFilterQuery::excluding($livewire, $filterName);
        $relation = $tableQuery->getRelation($relationship);
        Assert::isInstanceOf($relation, BelongsToMany::class);

        $usedKeys = DB::table($relation->getTable())
            ->select($relation->getRelatedPivotKeyName())
            ->whereIn(
                $relation->getForeignPivotKeyName(),
                $tableQuery->select($tableQuery->getModel()->getQualifiedKeyName())->toBase(),
            );
        if ($relation instanceof MorphToMany) {
            $usedKeys->where($relation->getMorphType(), $relation->getMorphClass());
        }

        return $usedKeys;
    }
}
