<?php

declare(strict_types=1);

namespace App\Filament\Infolists\Snapshot;

use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Facades\Authentication;
use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Services\Snapshot\SnapshotApprovalService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ViewEntry;
use Filament\Support\Enums\Width;
use Livewire\Component;
use Webmozart\Assert\Assert;

use function __;
use function redirect;

class SnapshotApprovalButtons
{
    public static function isSignedByCurrentUser(Snapshot $snapshot): bool
    {
        return self::getCurrentUserApprovalStatus($snapshot)?->isSigned() ?? false;
    }

    private static function isApprovedByCurrentUser(Snapshot $snapshot): bool
    {
        return self::getCurrentUserApprovalStatus($snapshot) === SnapshotApprovalStatus::APPROVED;
    }

    private static function isDeclinedByCurrentUser(Snapshot $snapshot): bool
    {
        return self::getCurrentUserApprovalStatus($snapshot) === SnapshotApprovalStatus::DECLINED;
    }

    private static function getCurrentUserApprovalStatus(Snapshot $snapshot): ?SnapshotApprovalStatus
    {
        return self::getCurrentUserApproval($snapshot)?->status;
    }

    public static function getCurrentUserApproval(Snapshot $snapshot): ?SnapshotApproval
    {
        /** @var SnapshotApproval|null $snapshotApproval */
        $snapshotApproval = $snapshot->snapshotApprovals()
            ->where('assigned_to', Authentication::user()->id)
            ->first();

        return $snapshotApproval;
    }

    public static function make(): ViewEntry
    {
        return ViewEntry::make('snapshot_approval_actions')
            ->view('filament.infolists.components.entries.snapshot_approval_actions')
            ->registerActions([
                self::getApproveAction(),
                self::getDeclineAction(),
            ]);
    }

    private static function getApproveAction(): Action
    {
        return Action::make('snapshot_approval_approve_action')
            ->label(__('snapshot_approval.approve'))
            ->color(static function (Snapshot $snapshot): string {
                return self::isDeclinedByCurrentUser($snapshot) ? 'gray' : 'success';
            })
            ->icon('heroicon-o-check-circle')
            ->action(
                static function (
                    array $arguments,
                    Component $livewire,
                    Snapshot $snapshot,
                    SnapshotApprovalService $snapshotApprovalService,
                ): void {
                    $snapshotApprovalService->sign($snapshot, Authentication::user(), SnapshotApprovalStatus::APPROVED);

                    Assert::keyExists($arguments, 'next');
                    $next = $arguments['next'];
                    Assert::boolean($next);

                    if ($next) {
                        redirect(ViewSnapshot::getNextUrl($snapshot));
                    }
                },
            )
            ->after(static function (Component $livewire): void {
                $livewire->dispatch(ViewSnapshot::REFRESH_LIVEWIRE_COMPONENT);
            })
            ->requiresConfirmation()
            ->modalHeading(__('snapshot_approval.approve_confirm_heading'))
            ->modalDescription(__('snapshot_approval.approve_confirm_description'))
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitAction(false)
            ->extraModalFooterActions(static function (Action $action, Snapshot $record): array {
                return [
                    $action->makeModalSubmitAction(__('snapshot_approval.approve_submit_next'), ['next' => true])
                        ->icon(null)
                        ->visible(static function () use ($record): bool {
                            return ViewSnapshot::
                                getNext($record) !== null;
                        })
                        ->color('success'),
                    $action->makeModalSubmitAction(__('snapshot_approval.approve_submit'), ['next' => false])
                        ->icon(null)
                        ->color('success'),
                ];
            })
            ->hidden(self::isApprovedByCurrentUser(...));
    }

    private static function getDeclineAction(): Action
    {
        return Action::make('snapshot_approval_decline_action')
            ->label(__('snapshot_approval.decline'))
            ->color('gray')
            ->icon('heroicon-o-x-mark')
            ->action(
                static function (
                    array $arguments,
                    array $data,
                    Snapshot $snapshot,
                    SnapshotApprovalService $snapshotApprovalService,
                ): void {
                    $notes = $data['notes'];
                    Assert::nullOrString($notes);

                    $snapshotApprovalService->sign(
                        $snapshot,
                        Authentication::user(),
                        SnapshotApprovalStatus::DECLINED,
                        $notes,
                    );

                    Assert::keyExists($arguments, 'next');
                    $next = $arguments['next'];
                    Assert::boolean($next);

                    if ($next) {
                        redirect(ViewSnapshot::getNextUrl($snapshot));
                    }
                },
            )
            ->after(static function (Component $livewire): void {
                $livewire->dispatch(ViewSnapshot::REFRESH_LIVEWIRE_COMPONENT);
            })
            ->schema([
                Textarea::make('notes')
                    ->label(__('snapshot_approval.notes')),
            ])
            ->requiresConfirmation()
            ->modalHeading(__('snapshot_approval.decline_confirm_heading'))
            ->modalDescription(__('snapshot_approval.decline_confirm_description'))
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitAction(false)
            ->extraModalFooterActions(static function (Action $action, Snapshot $record): array {
                return [
                    $action->makeModalSubmitAction(__('snapshot_approval.decline_submit_next'), ['next' => true])
                        ->icon(null)
                        ->visible(static function () use ($record): bool {
                            return ViewSnapshot::getNext($record) !== null;
                        })
                        ->color('danger'),
                    $action->makeModalSubmitAction(__('snapshot_approval.decline_submit'), ['next' => false])
                        ->icon(null)
                        ->color('danger'),
                ];
            })
            ->hidden(self::isDeclinedByCurrentUser(...));
    }
}
