<?php

declare(strict_types=1);

namespace App\Filament\Resources\SnapshotResource\Pages;

use App\Enums\Authorization\Permission;
use App\Facades\Authorization;
use App\Facades\Snapshot as SnapshotFacade;
use App\Filament\Actions\ExportToPdfAction;
use App\Filament\Infolists\Snapshot\ViewSnapshotSections;
use App\Filament\Resources\Pages\Concerns\AuthorizesOnRecordOnly;
use App\Filament\Resources\PersonalSnapshotApprovalResource;
use App\Filament\Resources\SnapshotResource;
use App\Models\Snapshot;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use App\Models\States\Snapshot\InReview;
use App\Models\States\Snapshot\Obsolete;
use App\Models\States\SnapshotState;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\On;
use Spatie\ModelStates\Exceptions\InvalidConfig;
use Webmozart\Assert\Assert;

use function __;
use function sprintf;

class ViewSnapshot extends ViewRecord
{
    use AuthorizesOnRecordOnly;

    public const string REFRESH_LIVEWIRE_COMPONENT = 'refresh-view-snapshot-event';

    protected static string $resource = SnapshotResource::class;

    public function getBreadcrumbs(): array
    {
        $snapshot = $this->getSnapshot();
        $snapshoutSource = $snapshot->snapshotSource;

        if ($snapshoutSource === null) {
            return [];
        }

        /** @var class-string<Resource> $resource */
        $resource = Filament::getModelResource($snapshoutSource);
        $resourceUrl = $resource::getGlobalSearchResultUrl($snapshoutSource);

        if ($resourceUrl !== null) {
            return [
                $resourceUrl => __('snapshot.back_to_edit'),
            ];
        }
        return [];
    }

    public function getTitle(): string
    {
        $snapshot = $this->getSnapshot();

        return __('snapshot.view_title', ['name' => $snapshot->name, 'version' => $snapshot->version]);
    }

    public function getSubheading(): Htmlable
    {
        $snapshot = $this->getSnapshot();

        return new HtmlString(Blade::render(
            '<x-filament::badge :color="$color" class="inline-flex">{{ $label }}</x-filament::badge>',
            SnapshotFacade::getStatusBadge($snapshot),
        ));
    }

    /**
     * @return array<Action>
     *
     * @throws InvalidConfig
     */
    protected function getHeaderActions(): array
    {
        $secondaryActions = $this->getSecondaryActions();
        $primaryActions = [];
        foreach ($this->getSnapshotWorkflowActions() as $snapshotState => $action) {
            if ($snapshotState === Approved::$name && $this->showsReviewStep()) {
                continue;
            }

            if ($snapshotState === Established::$name && $this->showsEstablishAction()) {
                continue;
            }

            if ($snapshotState === Obsolete::$name) {
                continue;
            }

            $primaryActions[] = $action;
        }

        return [...$secondaryActions, ...$primaryActions];
    }

    /**
     * @return array<Action>
     */
    private function getSecondaryActions(): array
    {
        return [
            Action::make('approve_view_next')
                ->label(__('snapshot_approval.view_next'))
                ->color('gray')
                ->visible(static function (Snapshot $record): bool {
                    if (!Authorization::hasPermission(Permission::SNAPSHOT_APPROVAL_UPDATE_PERSONAL)) {
                        return false;
                    }

                    return self::getNext($record) !== null;
                })
                ->url(static function (Snapshot $record): ?string {
                    return self::getNextUrl($record);
                }),
        ];
    }

    #[On(self::REFRESH_LIVEWIRE_COMPONENT)]
    public function refreshSnapshot(): void
    {
        // Livewire re-renders the page after this call.
    }

    public function infolist(Schema $schema): Schema
    {
        $snapshot = $this->getSnapshot();
        $replacementHelpText = ViewSnapshotSections::replacementHelp($snapshot);
        $replacementHelp = Text::make((string) $replacementHelpText)
            ->visible($replacementHelpText !== null);

        $content = $this->showsReviewStep()
            ? [...$this->getReviewComponents(), ViewSnapshotSections::relatedSnapshotSources()]
            : [
                $replacementHelp,
                ViewSnapshotSections::approvals(),
                ViewSnapshotSections::contentWithApproval(),
                ViewSnapshotSections::relatedSnapshotSources(),
                ...$this->getEstablishComponents(),
            ];

        return $schema
            ->schema([
                Grid::make(['default' => 1, 'xl' => 4])
                    ->schema([
                        Group::make($content)
                            ->columnSpan(['xl' => 3]),
                        Group::make([
                            ViewSnapshotSections::progress(),
                            ViewSnapshotSections::properties($this->getPropertiesActions()),
                        ]),
                    ]),
                ViewSnapshotSections::history(),
            ])
            ->columns(1);
    }

    /**
     * @return array<Action>
     *
     * @throws InvalidConfig
     */
    private function getPropertiesActions(): array
    {
        $obsoleteAction = $this->getSnapshotWorkflowActions()[Obsolete::$name] ?? null;

        return $obsoleteAction === null
            ? [ExportToPdfAction::make()]
            : [ExportToPdfAction::make(), $obsoleteAction];
    }

    private function showsEstablishAction(): bool
    {
        $snapshot = $this->getSnapshot();

        return ViewSnapshotSections::showsEstablishAction($snapshot);
    }

    /**
     * @return array<Callout|Actions>
     *
     * @throws InvalidConfig
     */
    private function getEstablishComponents(): array
    {
        $establishAction = $this->getSnapshotWorkflowActions()[Established::$name] ?? null;
        if ($establishAction === null || !$this->showsEstablishAction()) {
            return [];
        }

        return [
            ViewSnapshotSections::establishNotReadyNotice(),
            Actions::make([$establishAction])
                ->key('snapshot_establish_actions')
                ->alignEnd(),
        ];
    }

    private function showsReviewStep(): bool
    {
        $snapshot = $this->getSnapshot();

        return $snapshot->state instanceof InReview
            && Authorization::hasPermission(Permission::SNAPSHOT_STATE_TO_APPROVE);
    }

    /**
     * @return array<Text|Section|Callout>
     *
     * @throws InvalidConfig
     */
    private function getReviewComponents(): array
    {
        $approveAction = $this->getSnapshotWorkflowActions()[Approved::$name] ?? null;
        $snapshot = $this->getSnapshot();

        $checkDescription = __('snapshot.review_check_description');
        $replacementHelp = ViewSnapshotSections::replacementHelp($snapshot);
        if ($replacementHelp !== null) {
            $checkDescription = sprintf('%s %s', $checkDescription, $replacementHelp);
        }

        $reviewActions = ViewEntry::make('snapshot_review_actions')
            ->view('filament.infolists.components.entries.snapshot_review_actions')
            ->registerActions($approveAction === null ? [] : [$approveAction]);

        return [
            Text::make($checkDescription),
            ViewSnapshotSections::approveNotReadyNotice(),
            ViewSnapshotSections::contentWithApproval($reviewActions),
        ];
    }

    /**
     * @return array<string, Action>
     *
     * @throws InvalidConfig
     */
    private function getSnapshotWorkflowActions(): array
    {
        $snapshot = $this->getSnapshot();
        /** @var array<int, string> $transitionableStates */
        $transitionableStates = $snapshot->state->transitionableStates();

        $actions = [];
        foreach ($transitionableStates as $transitionableState) {
            /** @var SnapshotState $snapshotState */
            $snapshotState = SnapshotState::make($transitionableState, $snapshot);
            $action = $snapshotState::getAction();

            $actions[$snapshotState::$name] = $action::makeForSnapshotState($snapshot, $snapshotState)
                ->after(static function (Action $action) use ($snapshot): void {
                    $action->redirect(self::getUrl(['record' => $snapshot]));
                });
        }

        return $actions;
    }

    private function getSnapshot(): Snapshot
    {
        $snapshot = $this->record;
        Assert::isInstanceOf($snapshot, Snapshot::class);

        return $snapshot;
    }

    public static function getNext(Snapshot $current): ?Snapshot
    {
        $unsigned = PersonalSnapshotApprovalResource::getAttentionQuery()
            ->whereNot('id', $current->id->toString());

        $older = (clone $unsigned)->where(static function (Builder $query) use ($current): void {
            $query->where('created_at', '<', $current->created_at)
                ->orWhere(static function (Builder $query) use ($current): void {
                    $query->where('created_at', $current->created_at)
                        ->where('id', '<', $current->id->toString());
                });
        });

        return $older->first() ?? $unsigned->first();
    }

    public static function getNextUrl(Snapshot $current): ?string
    {
        $next = self::getNext($current);
        Assert::notNull($next);

        return self::getUrl(['record' => $next]);
    }
}
