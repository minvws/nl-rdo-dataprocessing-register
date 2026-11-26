<?php

declare(strict_types=1);

namespace App\Services\Snapshot;

use App\Enums\Authorization\Role;
use App\Enums\Snapshot\SnapshotApprovalLogMessageType;
use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Mail\SnapshotApproval\ApprovalNotification;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\SnapshotApprovalLog;
use App\Models\User;
use App\Services\User\UserByRoleService;
use Illuminate\Support\Facades\Mail;
use Webmozart\Assert\Assert;

class SnapshotApprovalService
{
    public function __construct(
        private readonly SnapshotService $snapshotService,
        private readonly UserByRoleService $userByRoleService,
    ) {
    }

    public function create(Snapshot $snapshot, User $requestedBy, User $assignedTo): void
    {
        $snapshotApproval = new SnapshotApproval();
        $snapshotApproval->snapshot_id = $snapshot->id;
        $snapshotApproval->requested_by = $requestedBy->id;
        $snapshotApproval->assigned_to = $assignedTo->id;
        $snapshotApproval->save();

        SnapshotApprovalLog::create([
            'snapshot_id' => $snapshot->id,
            'user_id' => $requestedBy->id,
            'message' => [
                'type' => SnapshotApprovalLogMessageType::APPROVAL_REQUEST,
                'assigned_to' => $snapshotApproval->assignedTo->logName,
            ],
        ]);
    }

    public function delete(SnapshotApproval $snapshotApproval, User $user): void
    {
        SnapshotApprovalLog::create([
            'snapshot_id' => $snapshotApproval->snapshot->id,
            'user_id' => $user->id,
            'message' => [
                'type' => SnapshotApprovalLogMessageType::APPROVAL_REQUEST_DELETE,
                'assigned_to' => $snapshotApproval->assignedTo->logName,
            ],
        ]);

        $snapshotApproval->delete();
    }

    public function sign(Snapshot $snapshot, User $user, SnapshotApprovalStatus $status, ?string $notes = null): void
    {
        Assert::true($this->snapshotService->canBeSigned($snapshot));

        /** @var SnapshotApproval $snapshotApproval */
        $snapshotApproval = $snapshot->snapshotApprovals()
            ->firstOrCreate([
                'assigned_to' => $user->id,
            ]);

        $this->setStatus($user, $snapshotApproval, $status, $notes);
    }

    private function setStatus(User $user, SnapshotApproval $snapshotApproval, SnapshotApprovalStatus $status, ?string $notes = null): void
    {
        $snapshotApproval->status = $status;
        $snapshotApproval->save();

        SnapshotApprovalLog::create([
            'snapshot_id' => $snapshotApproval->snapshot->id,
            'user_id' => $user->id,
            'message' => [
                'type' => SnapshotApprovalLogMessageType::APPROVAL_UPDATE,
                'assigned_to' => $snapshotApproval->assignedTo->logName,
                'status' => $status->value,
                'notes' => $notes,
            ],
        ]);

        $privacyOfficers = $this->userByRoleService->getUsersByOrganisationRole(
            $snapshotApproval->snapshot->organisation,
            [Role::PRIVACY_OFFICER],
        );

        foreach ($privacyOfficers as $privacyOfficer) {
            Mail::to($privacyOfficer)
                ->queue(new ApprovalNotification($snapshotApproval));
        }
    }
}
