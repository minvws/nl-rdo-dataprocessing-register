<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Concerns;

use App\Filament\Actions\RestoreRecordAction;
use App\Services\DateFormatService;
use Carbon\CarbonImmutable;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Webmozart\Assert\Assert;

use function __;

trait ShowsTrashedRecord
{
    final public function cacheInteractsWithHeaderActions(): void
    {
        if (!$this->isTrashed()) {
            parent::cacheInteractsWithHeaderActions();

            return;
        }

        $resource = static::getResource();
        Assert::subclassOf($resource, Resource::class);

        $restoreAction = RestoreRecordAction::make()
            ->successRedirectUrl(static fn (Model $record): string => $resource::getUrl('view', ['record' => $record]));

        $this->cacheAction($restoreAction);
        $this->cachedHeaderActions = [$restoreAction];
    }

    final public function getInfolistContentComponent(): Component
    {
        $infolist = parent::getInfolistContentComponent();

        if (!$this->isTrashed()) {
            return $infolist;
        }

        $deletedAt = $this->getRecord()->getAttribute('deleted_at');
        Assert::isInstanceOf($deletedAt, CarbonImmutable::class);

        return Group::make([
            Callout::make(__('general.trashed_notice', ['date' => DateFormatService::toDateTime($deletedAt)]))
                ->warning(),
            $infolist,
        ]);
    }

    final protected function resolveRecord(int|string $key): Model
    {
        $resource = static::getResource();
        Assert::subclassOf($resource, Resource::class);

        $record = $resource::resolveRecordRouteBinding(
            $key,
            static fn (Builder $query): Builder => $resource::canRestoreAny()
                ? $query->withoutGlobalScope(SoftDeletingScope::class)->useWritePdo()
                : $query->useWritePdo(),
        );

        if ($record === null) {
            throw (new ModelNotFoundException())->setModel($resource::getModel(), [$key]);
        }

        return $record;
    }

    private function isTrashed(): bool
    {
        return $this->getRecord()->getAttribute('deleted_at') !== null;
    }
}
