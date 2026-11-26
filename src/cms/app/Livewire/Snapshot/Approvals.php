<?php

declare(strict_types=1);

namespace App\Livewire\Snapshot;

use App\Collections\SnapshotApprovalCollection;
use App\Enums\Authorization\Permission;
use App\Enums\Authorization\Role;
use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Facades\Authentication;
use App\Facades\Authorization;
use App\Facades\Snapshot as SnapshotFacade;
use App\Filament\Forms\Components\CheckboxList;
use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Filament\Tables\Columns\IconColumn;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\States\Snapshot\Approved;
use App\Models\User;
use App\Services\DateFormatService;
use App\Services\Snapshot\SnapshotApprovalService;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\On;
use Livewire\Component;
use Webmozart\Assert\Assert;

use function __;
use function sprintf;
use function view;

class Approvals extends Component implements HasActions, HasForms, HasTable
{
    use InteractsWithActions;
    use InteractsWithTable;
    use InteractsWithForms;

    public Snapshot $snapshot;

    public function table(Table $table): Table
    {
        return $table
            ->heading(new HtmlString(Blade::render(
                '{{ $title }} <x-filament::badge class="ms-2 inline-flex align-middle">{{ $count }}</x-filament::badge>',
                [
                    'title' => __('snapshot.approvals'),
                    'count' => sprintf(
                        '%s / %s',
                        SnapshotFacade::countApproved($this->snapshot),
                        SnapshotFacade::countTotal($this->snapshot),
                    ),
                ],
            )))
            ->query(SnapshotApproval::where(['snapshot_id' => $this->snapshot->id]))
            ->columns([
                IconColumn::make('status')
                    ->label(__('snapshot_approval.approved_column'))
                    ->color(static function (SnapshotApprovalStatus $state): string {
                        return match ($state) {
                            SnapshotApprovalStatus::APPROVED => 'success',
                            SnapshotApprovalStatus::DECLINED => 'danger',
                            SnapshotApprovalStatus::UNKNOWN => 'gray',
                        };
                    })
                    ->icon(static function (SnapshotApprovalStatus $state): string {
                        return match ($state) {
                            SnapshotApprovalStatus::APPROVED => 'heroicon-o-check-circle',
                            SnapshotApprovalStatus::DECLINED => 'heroicon-o-x-mark',
                            SnapshotApprovalStatus::UNKNOWN => 'heroicon-o-clock',
                        };
                    })
                    ->textAlternative(static function (SnapshotApprovalStatus $state): string {
                        return $state->getLabel();
                    }),
                TextColumn::make('assignedTo.name')
                    ->label(__('snapshot_approval.assigned_to')),
                TextColumn::make('updated_at')
                    ->label(__('snapshot_approval.signed_at'))
                    ->state(static function (SnapshotApproval $record): ?CarbonImmutable {
                        return $record->status->isSigned() ? $record->updated_at : null;
                    })
                    ->dateTime(DateFormatService::FORMAT_DATE_TIME, DateFormatService::getDisplayTimezone()),
                TextColumn::make('notified_at')
                    ->label(__('snapshot_approval.last_mailed_at'))
                    ->visibleFrom('xl')
                    ->dateTime(DateFormatService::FORMAT_DATE_TIME, DateFormatService::getDisplayTimezone()),
            ])
            ->emptyStateHeading(__('snapshot_approval.table_empty_heading'))
            ->emptyStateDescription(null)
            ->headerActions([
                Action::make('snapshot_approval_request_action')
                    ->label(__('snapshot_approval.request'))
                    ->color(SnapshotFacade::countTotal($this->snapshot) > 0 ? 'gray' : 'primary')
                    ->modalDescription(__('snapshot_approval.request_description'))
                    ->modalSubmitActionLabel(__('snapshot_approval.request_submit'))
                    ->modalWidth(Width::Medium)
                    ->schema($this->createRequestApprovalForm())
                    ->visible(
                        $this->snapshot->state instanceof Approved
                        && Authorization::hasPermission(Permission::SNAPSHOT_APPROVAL_CREATE)
                        && $this->getInvitableMandateHolders() !== [],
                    )
                    ->action(function (array $data, SnapshotApprovalService $snapshotApprovalService): void {
                        $requestedBy = Authentication::user();
                        Assert::keyExists($data, 'user_ids');
                        Assert::isArray($data['user_ids']);

                        foreach ($data['user_ids'] as $userId) {
                            $assignedTo = User::where('id', $userId)->firstOrFail();
                            $snapshotApprovalService->create($this->snapshot, $requestedBy, $assignedTo);
                        }
                    })
                    ->after(static function (Component $livewire): void {
                        $livewire->dispatch(ViewSnapshot::REFRESH_LIVEWIRE_COMPONENT);
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('snapshot_approval_notify_bulk_delete')
                    ->label(__('general.delete'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(Authorization::hasPermission(Permission::SNAPSHOT_APPROVAL_DELETE))
                    ->requiresConfirmation()
                    ->modalHeading(__('snapshot_approval.bulk_delete_confirm_heading'))
                    ->modalDescription(__('snapshot_approval.bulk_delete_confirm_description'))
                    ->modalSubmitActionLabel(__('snapshot_approval.bulk_delete_submit'))
                    ->deselectRecordsAfterCompletion()
                    ->action(
                        static function (SnapshotApprovalCollection $records, SnapshotApprovalService $snapshotApprovalService): void {
                            $records->each(static function (SnapshotApproval $snapshotApproval) use ($snapshotApprovalService): void {
                                $snapshotApprovalService->delete($snapshotApproval, Authentication::user());
                            });
                        },
                    )
                    ->after(static function (Component $livewire): void {
                        $livewire->dispatch(ViewSnapshot::REFRESH_LIVEWIRE_COMPONENT);
                    }),
            ])->paginated(false);
    }

    #[On(ViewSnapshot::REFRESH_LIVEWIRE_COMPONENT)]
    public function render(): View
    {
        return view('livewire.filament.table');
    }

    /**
     * @return array<\Filament\Schemas\Components\Component>
     */
    private function createRequestApprovalForm(): array
    {
        return [
            CheckboxList::makeWithValidatedOptions('user_ids', $this->getInvitableMandateHolders())
                ->label(__('snapshot_approval.request_users'))
                ->required(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getInvitableMandateHolders(): array
    {
        $users = $this->snapshot->organisation->users()
            ->whereHas('organisationRoles', static function (Builder $query): void {
                $query->where(['role' => Role::MANDATE_HOLDER]);
            })
            ->whereNot('user_id', Authentication::user()->id)
            ->whereNotIn('user_id', $this->snapshot->snapshotApprovals()
                ->get(['assigned_to'])
                ->pluck('assigned_to')
                ->toArray())
            ->get()
            ->pluck('name', 'id')
            ->sort()
            ->all();
        Assert::isMap($users);

        return $users;
    }
}
