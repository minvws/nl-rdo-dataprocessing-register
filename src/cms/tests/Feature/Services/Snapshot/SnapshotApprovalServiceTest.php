<?php

declare(strict_types=1);

use App\Enums\Authorization\Role;
use App\Enums\Snapshot\SnapshotApprovalLogMessageType;
use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Mail\SnapshotApproval\ApprovalNotification;
use App\Models\Organisation;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\SnapshotApprovalLog;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\InReview;
use App\Models\User;
use App\Services\Snapshot\SnapshotApprovalService;
use Illuminate\Support\Facades\Mail;

it('can create', function (): void {
    $snapshot = Snapshot::factory()->create();
    $user = User::factory()->create();

    /** @var SnapshotApprovalService $snapshotApprovalService */
    $snapshotApprovalService = $this->app->get(SnapshotApprovalService::class);
    $snapshotApprovalService->create($snapshot, $user, $user);

    $this->assertDatabaseHas(SnapshotApproval::class, [
        'snapshot_id' => $snapshot->id,
    ]);
    $this->assertDatabaseHas(SnapshotApprovalLog::class, [
        'snapshot_id' => $snapshot->id,
    ]);
});

it('can delete', function (): void {
    $snapshot = Snapshot::factory()->create();
    $snapshotApproval = SnapshotApproval::factory()
        ->for($snapshot)
        ->create();
    $user = User::factory()->create();

    /** @var SnapshotApprovalService $snapshotApprovalService */
    $snapshotApprovalService = $this->app->get(SnapshotApprovalService::class);
    $snapshotApprovalService->delete($snapshotApproval, $user);

    $this->assertDatabaseMissing(SnapshotApproval::class, [
        'id' => $snapshotApproval->id,
    ]);
    $this->assertDatabaseHas(SnapshotApprovalLog::class, [
        'snapshot_id' => $snapshot->id,
    ]);
});

it('can set status to approved', function (): void {
    $snapshot = Snapshot::factory()->create(['state' => Approved::class]);
    $user = User::factory()->create();
    $snapshotApproval = SnapshotApproval::factory()
        ->for($snapshot)
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
            'assigned_to' => $user->id,
        ]);
    Mail::fake();

    /** @var SnapshotApprovalService $snapshotApprovalService */
    $snapshotApprovalService = $this->app->get(SnapshotApprovalService::class);
    $snapshotApprovalService->sign($snapshot, $user, SnapshotApprovalStatus::APPROVED);

    $snapshotApproval->refresh();
    expect($snapshotApproval->status)
        ->toBe(SnapshotApprovalStatus::APPROVED);
    $this->assertDatabaseHas(SnapshotApprovalLog::class, [
        'snapshot_id' => $snapshot->id,
        'user_id' => $user->id,
        'message->type' => SnapshotApprovalLogMessageType::APPROVAL_UPDATE,
    ]);

    Mail::assertNotSent(ApprovalNotification::class);
});

it('can set status to approved with notification to other approvals', function (): void {
    $organisation = Organisation::factory()->create();

    $snapshot = Snapshot::factory()
        ->for($organisation)
        ->create(['state' => Approved::class]);
    $user = User::factory()
        ->hasAttached($organisation)
        ->create();
    $snapshotApproval = SnapshotApproval::factory()
        ->for($snapshot)
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
            'assigned_to' => $user->id,
        ]);
    User::factory()
        ->hasAttached($organisation)
        ->hasOrganisationRole(Role::PRIVACY_OFFICER, $organisation)
        ->create();
    Mail::fake();

    /** @var SnapshotApprovalService $snapshotApprovalService */
    $snapshotApprovalService = $this->app->get(SnapshotApprovalService::class);
    $snapshotApprovalService->sign($snapshot, $user, SnapshotApprovalStatus::APPROVED);

    $snapshotApproval->refresh();
    expect($snapshotApproval->status)
        ->toBe(SnapshotApprovalStatus::APPROVED);

    Mail::assertQueued(ApprovalNotification::class);
});

it('can set status to declined', function (): void {
    $snapshot = Snapshot::factory()->create(['state' => Approved::class]);
    $user = User::factory()->create();
    $snapshotApproval = SnapshotApproval::factory()
        ->for($snapshot)
        ->create([
            'status' => SnapshotApprovalStatus::UNKNOWN,
            'assigned_to' => $user->id,
        ]);

    /** @var SnapshotApprovalService $snapshotApprovalService */
    $snapshotApprovalService = $this->app->get(SnapshotApprovalService::class);
    $snapshotApprovalService->sign($snapshot, $user, SnapshotApprovalStatus::DECLINED, fake()->sentence());

    $snapshotApproval->refresh();
    expect($snapshotApproval->status)
        ->toBe(SnapshotApprovalStatus::DECLINED);
});

it('can not sign a version that is still in review', function (): void {
    $snapshot = Snapshot::factory()->create(['state' => InReview::class]);
    $user = User::factory()->create();

    /** @var SnapshotApprovalService $snapshotApprovalService */
    $snapshotApprovalService = $this->app->get(SnapshotApprovalService::class);

    expect(static function () use ($snapshotApprovalService, $snapshot, $user): void {
        $snapshotApprovalService->sign($snapshot, $user, SnapshotApprovalStatus::APPROVED);
    })->toThrow(InvalidArgumentException::class)
        ->and($snapshot->snapshotApprovals()->count())->toBe(0);
});
