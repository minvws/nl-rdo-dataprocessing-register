<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Models\Contracts\SnapshotSource;
use Filament\Resources\Resource as FilamentResource;
use Illuminate\Database\Eloquent\Model;

use function is_subclass_of;

/**
 * @template TModel of Model = Model
 *
 * @extends FilamentResource<TModel>
 */
abstract class Resource extends FilamentResource
{
    protected static bool $hasNavigationBadge = false;

    public static function getNavigationBadge(): ?string
    {
        if (self::hasSnapshotSourceModel()) {
            $query = static::getEloquentQuery();
            $query->scopes('needsAttention');
            $count = $query->count();

            return $count > 0 ? (string) $count : null;
        }

        if (static::$hasNavigationBadge === true) {
            return (string) static::getEloquentQuery()->count();
        }

        return null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'gray';
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        if (static::hasPage('edit') && static::canEdit($record)) {
            return static::getUrl('edit', ['record' => $record]);
        }

        return parent::getGlobalSearchResultUrl($record);
    }

    private static function hasSnapshotSourceModel(): bool
    {
        return is_subclass_of(static::getModel(), SnapshotSource::class);
    }
}
