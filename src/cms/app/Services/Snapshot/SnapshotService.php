<?php

declare(strict_types=1);

namespace App\Services\Snapshot;

use App\Enums\StateColor;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\InReview;

use function __;
use function sprintf;

class SnapshotService
{
    public function countApproved(Snapshot $snapshot): int
    {
        return SnapshotApproval::where('snapshot_id', $snapshot->id)
            ->approved()
            ->count();
    }

    public function countTotal(Snapshot $snapshot): int
    {
        return SnapshotApproval::where('snapshot_id', $snapshot->id)
            ->count();
    }

    public function isApproved(Snapshot $snapshot): bool
    {
        return Snapshot::query()->whereKey($snapshot->getKey())->whereApprovedByAllSigners()->toBase()->exists();
    }

    /**
     * @return array{label: string, color: string}
     */
    public function getStatusBadge(Snapshot $snapshot): array
    {
        $status = $this->getStatus($snapshot);

        return [
            'label' => __(sprintf('snapshot_state.label.%s', $status)),
            'color' => match ($status) {
                $snapshot->state::$name => $snapshot->state::$color->value,
                'declined' => StateColor::DANGER->value,
                default => StateColor::WARNING->value,
            },
        ];
    }

    private function getStatus(Snapshot $snapshot): string
    {
        if (!$snapshot->state instanceof Approved) {
            return $snapshot->state::$name;
        }

        if ($this->isApproved($snapshot)) {
            return 'signed';
        }

        if (Snapshot::query()->whereKey($snapshot->getKey())->whereDeclined()->toBase()->exists()) {
            return 'declined';
        }

        return $this->countTotal($snapshot) > 0 ? 'awaiting_signatures' : $snapshot->state::$name;
    }

    public function canBeSigned(Snapshot $snapshot): bool
    {
        return !$snapshot->state instanceof InReview;
    }

    public function isReadyToApprove(Snapshot $snapshot): bool
    {
        return !$snapshot->relatedSnapshotSourcesWithoutEstablishedSnapshot()->exists();
    }

    public function isReadyToEstablish(Snapshot $snapshot): bool
    {
        return $this->isApproved($snapshot)
            && !$snapshot->relatedSnapshotSourcesWithoutEstablishedSnapshot()->exists();
    }
}
