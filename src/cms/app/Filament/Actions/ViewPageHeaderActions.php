<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;

class ViewPageHeaderActions
{
    /**
     * @param array<Action> $menuActions
     *
     * @return array<Action|ActionGroup>
     */
    public static function make(array $menuActions = [], ?string $editLabel = null): array
    {
        return [
            ViewLatestSnapshotAction::make(),
            self::editAction($menuActions, $editLabel),
        ];
    }

    /**
     * @param array<Action> $menuActions
     *
     * @return array<Action|ActionGroup>
     */
    public static function makeWithSnapshotCreation(array $menuActions = [], ?string $editLabel = null): array
    {
        return [
            ViewLatestSnapshotAction::make(),
            CreateSnapshotAction::make('snapshot_create_first')
                ->color('gray')
                ->icon('heroicon-o-clipboard-document-check')
                ->hidden(ViewLatestSnapshotAction::hasLatestSnapshot(...)),
            self::editAction([
                CreateSnapshotAction::make()
                    ->hidden(static function (Model $record): bool {
                        return !ViewLatestSnapshotAction::hasLatestSnapshot($record);
                    }),
                ...$menuActions,
            ], $editLabel),
        ];
    }

    /**
     * @param array<Action> $menuActions
     */
    private static function editAction(array $menuActions, ?string $editLabel): Action|ActionGroup
    {
        $editAction = EditAction::make();
        if ($editLabel !== null) {
            $editAction->label($editLabel);
        }

        return $menuActions === [] ? $editAction : SplitActionGroup::make($editAction, $menuActions);
    }
}
