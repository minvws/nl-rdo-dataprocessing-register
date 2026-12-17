<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use App\Enums\StateColor;
use App\Models\Builders\SnapshotBuilder;
use App\Models\Contracts\Reviewable;
use App\Models\Contracts\SnapshotSource;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\InReview;
use App\Models\States\Snapshot\Obsolete;
use Filament\Forms\Components\ToggleButtons;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Webmozart\Assert\Assert;

use function __;
use function array_diff;
use function array_filter;
use function array_flip;
use function array_intersect;
use function array_intersect_key;
use function array_keys;
use function array_values;
use function implode;
use function in_array;
use function is_a;
use function is_array;
use function is_string;
use function sprintf;

class SnapshotStateFilter
{
    public const string NAME = 'latest_snapshot_state';
    private const string NONE = 'none';
    private const string SIGNED = 'signed';
    private const string DECLINED = 'declined';
    private const string REVIEW_EXPIRED = 'review_expired';

    public static function make(): Filter
    {
        return Filter::make(self::NAME)
            ->form([
                ToggleButtons::make('states')
                    ->label(__('snapshot.filter_on_state'))
                    ->hiddenLabel()
                    ->options(static function (HasTable $livewire, mixed $state): array {
                        $tableQuery = FacetedFilterQuery::excluding($livewire, self::NAME);
                        $model = $tableQuery->getModel()::class;
                        $selected = self::getStates(['states' => $state], $model);

                        $options = [];
                        foreach (self::getLabels($model) as $option => $label) {
                            $options[$option] = new HtmlString(Blade::render(
                                '{{ $label }} <x-filament::badge :color="$color" size="sm" class="ms-1">{{ $count }}</x-filament::badge>',
                                [
                                    'label' => $label,
                                    'color' => in_array($option, $selected, true) ? self::getColors()[$option] : 'gray',
                                    'count' => self::applyStates($tableQuery->clone(), [$option])->count(),
                                ],
                            ));
                        }

                        return $options;
                    })
                    ->colors(self::getColors())
                    ->multiple()
                    ->inline()
                    ->extraFieldWrapperAttributes(['class' => 'snapshot-state-filter']),
            ])
            ->query(static function (Builder $query, array $data): Builder {
                return self::applyStates($query, self::getStates($data, $query->getModel()::class));
            })
            ->indicateUsing(static function (array $data, Table $table): ?string {
                $model = $table->getModel();
                Assert::notNull($model);

                $labels = array_intersect_key(self::getLabels($model), array_flip(self::getStates($data, $model)));
                if ($labels === []) {
                    return null;
                }

                return sprintf('%s: %s', __('snapshot.state'), implode(', ', $labels));
            })
            ->columnSpanFull();
    }

    /**
     * @param array<array-key, mixed> $data
     * @param class-string<Model> $model
     *
     * @return array<string>
     */
    private static function getStates(array $data, string $model): array
    {
        $states = $data['states'] ?? [];
        if (!is_array($states)) {
            return [];
        }

        $supported = array_keys(self::getLabels($model));

        return array_values(array_intersect(array_filter($states, is_string(...)), $supported));
    }

    /**
     * @return array<string, string>
     */
    private static function getColors(): array
    {
        return [
            self::NONE => 'gray',
            InReview::$name => InReview::$color->value,
            Approved::$name => Approved::$color->value,
            self::SIGNED => StateColor::WARNING->value,
            self::DECLINED => StateColor::DANGER->value,
            Established::$name => Established::$color->value,
            Obsolete::$name => Obsolete::$color->value,
            self::REVIEW_EXPIRED => 'danger',
        ];
    }

    /**
     * @param class-string<Model> $model
     *
     * @return array<string, string>
     */
    private static function getLabels(string $model): array
    {
        if (is_a($model, Snapshot::class, true)) {
            return [
                InReview::$name => __('snapshot_state.label.in_review'),
                Approved::$name => __('snapshot_state.label.approved'),
                self::SIGNED => __('snapshot_state.label.signed'),
                self::DECLINED => __('snapshot_state.label.declined'),
                Established::$name => __('snapshot_state.label.established'),
                Obsolete::$name => __('snapshot_state.label.obsolete'),
                self::REVIEW_EXPIRED => __('snapshot.review_expired'),
            ];
        }

        $labels = [
            self::NONE => __('snapshot.no_version'),
            InReview::$name => __('snapshot_state.label.in_review'),
            Approved::$name => __('snapshot_state.label.approved'),
            self::SIGNED => __('snapshot_state.label.signed'),
            self::DECLINED => __('snapshot_state.label.declined'),
            Established::$name => __('snapshot_state.label.established'),
        ];

        if (is_a($model, Reviewable::class, true)) {
            $labels[self::REVIEW_EXPIRED] = __('snapshot.review_expired');
        }

        return $labels;
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     * @param array<string> $states
     *
     * @return Builder<TModel>
     */
    private static function applyStates(Builder $query, array $states): Builder
    {
        if ($states === []) {
            return $query;
        }

        $model = $query->getModel();
        if ($model instanceof Snapshot) {
            return self::applySnapshotStates($query, $states);
        }

        Assert::isInstanceOf($model, SnapshotSource::class);

        return $query->where(static function (Builder $query) use ($model, $states): void {
            foreach ($states as $state) {
                $query->orWhere(static function (Builder $query) use ($model, $state): void {
                    if ($state === self::REVIEW_EXPIRED) {
                        Assert::isInstanceOf($model, Reviewable::class);
                        $model->whereLatestSnapshotState($query, Established::$name);
                        $model->whereReviewExpired($query);

                        return;
                    }

                    if (in_array($state, [self::SIGNED, self::DECLINED], true)) {
                        $model->whereLatestSnapshotState($query, Approved::$name);
                        $query->whereHas('snapshots', static function (Builder $query) use ($state): void {
                            Assert::isInstanceOf($query, SnapshotBuilder::class);
                            match ($state) {
                                self::SIGNED => $query->whereSigned(),
                                default => $query->whereDeclined(),
                            };
                        });

                        return;
                    }

                    $model->whereLatestSnapshotState($query, $state === self::NONE ? null : $state);

                    if ($state === Approved::$name) {
                        $query->whereDoesntHave('snapshots', static function (Builder $query): void {
                            Assert::isInstanceOf($query, SnapshotBuilder::class);
                            $query->whereSigned();
                        });
                        $query->whereDoesntHave('snapshots', static function (Builder $query): void {
                            Assert::isInstanceOf($query, SnapshotBuilder::class);
                            $query->whereDeclined();
                        });
                    }

                    if ($state === Established::$name && $model instanceof Reviewable) {
                        $model->whereReviewNotExpired($query);
                    }
                });
            }
        });
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     * @param array<string> $states
     *
     * @return Builder<TModel>
     */
    private static function applySnapshotStates(Builder $query, array $states): Builder
    {
        return $query->where(static function (Builder $query) use ($states): void {
            $special = [Approved::$name, self::SIGNED, self::DECLINED, Established::$name, self::REVIEW_EXPIRED];
            $query->whereIn('state', array_diff($states, $special));

            foreach (array_intersect($states, $special) as $state) {
                $query->orWhere(static function (Builder $query) use ($state): void {
                    Assert::isInstanceOf($query, SnapshotBuilder::class);
                    match ($state) {
                        self::SIGNED => $query->whereSigned(),
                        self::DECLINED => $query->whereDeclined(),
                        Established::$name => $query->whereStateIn([Established::class])
                            ->whereNot(static fn (SnapshotBuilder $query) => self::whereSourceReviewExpired($query)),
                        self::REVIEW_EXPIRED => $query->whereStateIn([Established::class])
                            ->where(static fn (SnapshotBuilder $query) => self::whereSourceReviewExpired($query)),
                        default => $query->whereStateIn([Approved::class])
                            ->whereNot(static fn (SnapshotBuilder $query) => $query->whereSigned())
                            ->whereNot(static fn (SnapshotBuilder $query) => $query->whereDeclined()),
                    };
                });
            }
        });
    }

    private static function whereSourceReviewExpired(SnapshotBuilder $query): void
    {
        $query->whereHasMorph('snapshotSource', '*', static function (Builder $query): void {
            $model = $query->getModel();
            if (!$model instanceof Reviewable) {
                $query->whereRaw('false');

                return;
            }

            $model->whereReviewExpired($query);
        });
    }
}
