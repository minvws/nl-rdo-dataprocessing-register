<?php

declare(strict_types=1);

namespace App\Models\Contracts;

use App\Collections\SnapshotCollection;
use App\Models\Organisation;
use App\Models\Snapshot;
use App\Models\States\SnapshotState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

interface SnapshotSource
{
    /**
     * @return MorphMany<Snapshot, Model&$this>
     */
    public function snapshots(): MorphMany;

    /**
     * @param class-string<SnapshotState> $state
     */
    public function getSnapshotsWithState(string $state): SnapshotCollection;

    /**
     * @param array<class-string<SnapshotState>> $snapshotStates
     */
    public function getLatestSnapshotWithState(array $snapshotStates): ?Snapshot;

    public function getLatestSnapshot(): ?Snapshot;

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     */
    public function whereLatestSnapshotState(Builder $query, ?string $state): void;

    public function getOrganisation(): Organisation;

    public function getDisplayName(): string;

    /**
     * @return Collection<class-string<SnapshotSource>, Collection<int, Model&SnapshotSource>>
     */
    public function getRelatedSnapshotSources(): Collection;

    /**
     * @return list<string>
     */
    public static function getRelatedSnapshotSourceRelations(): array;
}
