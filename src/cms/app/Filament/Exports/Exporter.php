<?php

declare(strict_types=1);

namespace App\Filament\Exports;

use App\Filament\Resources\Resource;
use App\Models\Builders\SnapshotBuilder;
use App\Models\Contracts\SnapshotSource;
use App\Models\Scopes\TenantScope;
use App\Models\States\Snapshot\Established;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter as FilamentExporter;
use Filament\Actions\Exports\Models\Export;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Webmozart\Assert\Assert;

use function __;
use function array_fill_keys;
use function blank;
use function explode;
use function number_format;

abstract class Exporter extends FilamentExporter
{
    public static function getCompletedNotificationBody(Export $export): string
    {
        /** @var class-string<Model> $model */
        $model = $export->exporter::$model;

        /** @var class-string<Resource> $resource */
        $resource = Filament::getModelResource($model);

        return __('export.notification.body', [
            'total_rows' => number_format($export->total_rows),
            'successful_rows' => number_format($export->successful_rows),
            'failed_rows' => number_format($export->getFailedRowsCount()),
            'model' => $resource::getPluralModelLabel(),
        ]);
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     *
     * @return Builder<TModel>
     */
    public static function modifyQuery(Builder $query): Builder
    {
        $query = parent::modifyQuery($query)
            ->withGlobalScope('tenant', new TenantScope());

        $model = $query->getModel();
        if (!$model instanceof SnapshotSource) {
            return $query;
        }

        return $query->with(array_fill_keys($model::getRelatedSnapshotSourceRelations(), static function (Relation $relation): void {
            $relation->getQuery()
                ->withExists([
                    'snapshots as has_established_snapshot' => static function (SnapshotBuilder $query): void {
                        $query->whereStateIn([Established::class]);
                    },
                ])
                ->orderBy($relation->getRelated()->getQualifiedKeyName());
        }));
    }

    protected static function relatedSnapshotSourceColumn(string $name): ExportColumn
    {
        [$relation, $attribute] = explode('.', $name, 2);

        return ExportColumn::make($name)
            ->state(static function (Model $record) use ($relation, $attribute): array {
                $relatedRecords = $record->getRelationValue($relation);
                Assert::isInstanceOf($relatedRecords, Collection::class);

                return $relatedRecords
                    ->map(static function (Model $relatedRecord) use ($attribute): ?string {
                        $value = $relatedRecord->getAttribute($attribute);
                        if (blank($value)) {
                            return null;
                        }

                        Assert::string($value);

                        if ($relatedRecord->getAttribute('has_established_snapshot') === true) {
                            return $value;
                        }

                        return __('export.not_established', ['value' => $value]);
                    })
                    ->filter()
                    ->values()
                    ->all();
            });
    }
}
