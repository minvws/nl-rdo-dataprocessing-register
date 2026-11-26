<?php

declare(strict_types=1);

namespace App\Filament\Resources\PersonalSnapshotApprovalResource\Pages;

use App\Facades\Authentication;
use App\Filament\Resources\Pages\Concerns\PersistsFiltersInSession;
use App\Filament\Resources\PersonalSnapshotApprovalResource;
use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Models\Builders\SnapshotApprovalBuilder;
use App\Models\Builders\SnapshotBuilder;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;

use function __;
use function array_key_exists;
use function sprintf;

class ListPersonalSnapshotApprovalItems extends ListRecords
{
    use PersistsFiltersInSession;

    public const string TAB_ID_ALL = 'all';
    public const string TAB_ID_REVIEWED = 'reviewed';
    public const string TAB_ID_UNREVIEWED = 'unreviewed';

    protected static string $resource = PersonalSnapshotApprovalResource::class;

    public function getTabs(): array
    {
        return [
            self::TAB_ID_UNREVIEWED => Tab::make()
                ->label(__('snapshot_approval.unreviewed'))
                ->icon('heroicon-o-pencil-square')
                ->badge(static function (): ?int {
                    $count = PersonalSnapshotApprovalResource::getAttentionQuery()->count();

                    return $count > 0 ? $count : null;
                })
                ->modifyQueryUsing(static function (SnapshotBuilder $query): void {
                    $query->whereUnsignedBy(Authentication::user());
                }),
            self::TAB_ID_REVIEWED => Tab::make()
                ->label(__('snapshot_approval.reviewed'))
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(static function (SnapshotBuilder $query): void {
                    $query->whereHas('snapshotApprovals', static function (SnapshotApprovalBuilder $query): void {
                        $query->signed()->assignedTo(Authentication::user());
                    });
                }),
            self::TAB_ID_ALL => Tab::make()
                ->label(__('general.all'))
                ->icon('heroicon-o-rectangle-stack'),
        ];
    }

    protected function loadDefaultActiveTab(): void
    {
        if (!array_key_exists((string) $this->activeTab, $this->getCachedTabs())) {
            $this->activeTab = null;
        }

        parent::loadDefaultActiveTab();
    }

    public function table(Table $table): Table
    {
        return $table->description(function (): string {
            return __(sprintf('snapshot_approval.tab_intro.%s', $this->activeTab ?? self::TAB_ID_UNREVIEWED));
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('start_signing')
                ->label(__('snapshot_approval.start_signing'))
                ->visible(static function (): bool {
                    return PersonalSnapshotApprovalResource::getAttentionQuery()->exists();
                })
                ->url(static function (): ?string {
                    $first = PersonalSnapshotApprovalResource::getAttentionQuery()->first();

                    return $first === null ? null : ViewSnapshot::getUrl(['record' => $first]);
                }),
        ];
    }
}
