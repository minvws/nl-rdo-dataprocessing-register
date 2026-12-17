<?php

declare(strict_types=1);

namespace App\Filament\Actions\SnapshotTransition;

use App\Facades\Authorization;
use App\Models\Contracts\Publishable;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\Obsolete;
use App\Models\States\SnapshotState;
use App\Services\Snapshot\SnapshotStateTransitionService;
use Filament\Actions\Action;

use function __;
use function sprintf;

abstract class SnapshotTransitionAction extends Action
{
    public static function makeForSnapshotState(Snapshot $snapshot, SnapshotState $snapshotState): static
    {
        $label = __(sprintf('snapshot_state.transition.%s', $snapshotState::$name));

        return parent::make(sprintf('snapshot_transition_to_%s', $snapshotState::$name))
            ->color($snapshotState::$color->value)
            ->label($label)
            ->modalHeading(__(sprintf('snapshot_state.confirm_heading.%s', $snapshotState::$name)))
            ->modalDescription(static function () use ($snapshot, $snapshotState): string {
                $description = __(sprintf('snapshot_state.confirm_description.%s', $snapshotState::$name));

                $snapshotSource = $snapshot->snapshotSource;
                if (
                    $snapshotState instanceof Obsolete
                    && $snapshot->state instanceof Established
                    && $snapshotSource instanceof Publishable
                    && $snapshotSource->isPublished()
                ) {
                    return sprintf('%s %s', $description, __('snapshot_state.confirm_description_obsolete_published'));
                }

                return $description;
            })
            ->modalSubmitActionLabel($label)
            ->visible(Authorization::hasPermission($snapshotState::$requiredPermission))
            ->action(static function (SnapshotStateTransitionService $snapshotStateTransitionService) use (
                $snapshot,
                $snapshotState,
            ): void {
                $snapshotStateTransitionService->transitionToSnapshotState($snapshot, $snapshotState);
            })
            ->requiresConfirmation();
    }
}
