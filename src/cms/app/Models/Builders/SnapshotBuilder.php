<?php

declare(strict_types=1);

namespace App\Models\Builders;

use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Models\Organisation;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Approved;
use App\Models\States\SnapshotState;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

use function array_map;

/**
 * @extends Builder<Snapshot>
 */
class SnapshotBuilder extends Builder
{
    public function orderByVersion(): self
    {
        return $this->orderBy('version', 'desc');
    }

    public function whereUnsignedBy(User $user): self
    {
        return $this->whereHas('snapshotApprovals', static function (SnapshotApprovalBuilder $query) use ($user): void {
            $query->unsigned()->assignedTo($user);
        });
    }

    public function whereApprovedByAllSigners(): self
    {
        return $this->whereHas('snapshotApprovals')
            ->whereDoesntHave('snapshotApprovals', static function (SnapshotApprovalBuilder $query): void {
                $query->whereNot('status', SnapshotApprovalStatus::APPROVED);
            });
    }

    public function whereSigned(): self
    {
        return $this->whereStateIn([Approved::class])->whereApprovedByAllSigners();
    }

    public function whereDeclined(): self
    {
        return $this->whereStateIn([Approved::class])
            ->whereRelation('snapshotApprovals', 'status', SnapshotApprovalStatus::DECLINED);
    }

    public function whereOrganisation(Organisation $organisation): self
    {
        return $this->whereBelongsTo($organisation);
    }

    /**
     * @param array<class-string<SnapshotState>> $states
     */
    public function whereStateIn(array $states): self
    {
        $this->query->whereIn('state', array_map(static fn (string $state): string => $state::$name, $states));

        return $this;
    }
}
