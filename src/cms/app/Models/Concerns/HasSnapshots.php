<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Attributes\RelatedSnapshotSource;
use App\Collections\SnapshotCollection;
use App\Models\Builders\SnapshotBuilder;
use App\Models\Contracts\Reviewable;
use App\Models\Contracts\SnapshotSource;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\InReview;
use App\Models\States\SnapshotState;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use ReflectionClass;
use ReflectionMethod;
use Webmozart\Assert\Assert;

use function array_map;
use function call_user_func;

/**
 * @property-read SnapshotCollection $snapshots
 */
trait HasSnapshots
{
    /**
     * @param Builder<static> $query
     */
    final public function scopeNeedsAttention(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query
                ->whereDoesntHave('snapshots', static function (Builder $query): void {
                    $query->where('state', Established::$name);
                })
                ->orWhereHas('snapshots', static function (SnapshotBuilder $query): void {
                    $query->whereStateIn([InReview::class, Approved::class]);
                });

            if (!($this instanceof Reviewable)) {
                return;
            }

            $query->orWhere(function (Builder $query): void {
                $this->whereReviewExpired($query);
            });
        });
    }

    final public function getDisplayName(): string
    {
        $name = $this->getAttribute('name');
        Assert::string($name, 'name-attribute should be a string');

        return $name;
    }

    final public function getDisplayNameOrDefaultValue(?string $name): string
    {
        if ($name === null) {
            $name = '—';
        }

        return $name;
    }

    /**
     * @param array<class-string<SnapshotState>> $snapshotStates
     */
    final public function getLatestSnapshotWithState(array $snapshotStates): ?Snapshot
    {
        $snapshotStates = new Collection($snapshotStates);
        $states = $snapshotStates->map(static function (string $snapshotState): string {
            return $snapshotState::$name;
        });

        return $this->snapshots()
            ->whereIn('state', $states)
            ->orderBy('version', 'desc')
            ->first();
    }

    final public function getLatestSnapshot(): ?Snapshot
    {
        return $this->getLatestSnapshotWithState(self::getLatestSnapshotStates());
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     */
    final public function whereLatestSnapshotState(Builder $query, ?string $state): void
    {
        if ($state === null) {
            $query->whereNotExists($this->latestSnapshotStateQuery());

            return;
        }

        $query->whereExists(function (QueryBuilder $query) use ($state): void {
            $query->from('snapshots as latest')
                ->where('latest.snapshot_source_type', $this->getMorphClass())
                ->whereColumn('latest.snapshot_source_id', $this->getQualifiedKeyName())
                ->where('latest.state', $state)
                ->whereNotExists(static function (QueryBuilder $query): void {
                    $query->from('snapshots as newer')
                        ->whereColumn('newer.snapshot_source_type', 'latest.snapshot_source_type')
                        ->whereColumn('newer.snapshot_source_id', 'latest.snapshot_source_id')
                        ->whereIn('newer.state', self::getLatestSnapshotStateNames())
                        ->whereColumn('newer.version', '>', 'latest.version');
                });
        });
    }

    private function latestSnapshotStateQuery(): QueryBuilder
    {
        return DB::table('snapshots')
            ->select('state')
            ->where('snapshot_source_type', $this->getMorphClass())
            ->whereColumn('snapshot_source_id', $this->getQualifiedKeyName())
            ->whereIn('state', self::getLatestSnapshotStateNames())
            ->orderByDesc('version')
            ->limit(1);
    }

    /**
     * @return array<class-string<SnapshotState>>
     */
    private static function getLatestSnapshotStates(): array
    {
        return [InReview::class, Approved::class, Established::class];
    }

    /**
     * @return array<string>
     */
    private static function getLatestSnapshotStateNames(): array
    {
        return array_map(static function (string $state): string {
            return $state::$name;
        }, self::getLatestSnapshotStates());
    }

    /**
     * @return MorphMany<Snapshot, $this>
     */
    final public function snapshots(): MorphMany
    {
        return $this->morphMany(Snapshot::class, 'snapshot_source');
    }

    /**
     * @param Builder<static> $query
     */
    #[Scope]
    final protected function whereHasEstablishedSnapshot(Builder $query): void
    {
        $query->whereHas('snapshots', static function (Builder $query): void {
            $query->where('state', Established::$name);
        });
    }

    /**
     * @param class-string<SnapshotState> $state
     */
    final public function getSnapshotsWithState(string $state): SnapshotCollection
    {
        return $this->snapshots()
            ->where('state', $state::$name)
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->get();
    }

    /**
     * @return Collection<class-string<SnapshotSource>, Collection<int, Model&SnapshotSource>>
     */
    final public function getRelatedSnapshotSources(): Collection
    {
        $relatedSnapshotSources = [];

        foreach (self::getRelatedSnapshotSourceMethods() as $method) {
            $callable = [$this, $method->name];
            Assert::isCallable($callable);

            $relation = call_user_func($callable);
            Assert::isInstanceOf($relation, Relation::class);

            $relatedModels = $relation->get()->all();
            Assert::allIsInstanceOf($relatedModels, SnapshotSource::class);

            $attribute = $method->getAttributes(RelatedSnapshotSource::class)[0]->newInstance();
            $relatedSnapshotSources[$attribute->snapshotSourceClass] = new Collection($relatedModels);
        }

        return new Collection($relatedSnapshotSources);
    }

    /**
     * @return list<string>
     */
    final public static function getRelatedSnapshotSourceRelations(): array
    {
        $relations = [];

        foreach (self::getRelatedSnapshotSourceMethods() as $method) {
            $relations[] = $method->name;
        }

        return $relations;
    }

    /**
     * @return list<ReflectionMethod>
     */
    private static function getRelatedSnapshotSourceMethods(): array
    {
        $methods = [];

        foreach ((new ReflectionClass(static::class))->getMethods() as $method) {
            if ($method->getAttributes(RelatedSnapshotSource::class) === []) {
                continue;
            }

            $methods[] = $method;
        }

        return $methods;
    }
}
