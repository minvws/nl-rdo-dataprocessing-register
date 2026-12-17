<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use App\Filament\Pages\ProcessingRecordEditRecord;
use App\Filament\Resources\Resource;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager as FilamentRelationManager;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Webmozart\Assert\Assert;

use function __;
use function call_user_func;
use function is_a;
use function sprintf;

abstract class RelationManager extends FilamentRelationManager
{
    /** @var class-string<Resource> $resource */
    protected static string $resource;
    protected static string $languageFile;

    protected function makeTable(): Table
    {
        return parent::makeTable()
            ->paginated(!is_a($this->getPageClass(), ProcessingRecordEditRecord::class, true));
    }

    public function table(Table $table): Table
    {
        $resource = static::$resource;

        return $resource::table($table)
            ->filters([])
            ->recordUrl(static function (Model $record) use ($resource): string {
                return $resource::getUrl($resource::canEdit($record) ? 'edit' : 'view', ['record' => $record]);
            });
    }

    #[Unexposed]
    public function getDefaultActionUrl(Action $action): ?string
    {
        if ($action instanceof EditAction && static::$resource::hasPage('edit')) {
            return static::$resource::getUrl('edit', ['record' => $action->getRecord()]);
        }

        return parent::getDefaultActionUrl($action);
    }

    protected function makeAttachAction(string $recordTitleAttribute): AttachAction
    {
        return AttachAction::make()
            ->recordTitleAttribute($recordTitleAttribute)
            ->recordSelect(fn (Select $select): Select => $select
                ->getOptionLabelsUsing(function (array $values) use ($recordTitleAttribute): array {
                    $related = $this->getRelationship()->getModel();

                    return $related->newQuery()
                        ->whereKey($values)
                        ->pluck($recordTitleAttribute, $related->getKeyName())
                        ->all();
                }));
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $callable = [$ownerRecord, static::$relationship];
        Assert::isCallable($callable);

        $relation = call_user_func($callable);
        Assert::isInstanceOf($relation, Relation::class);

        return (string) $relation->count();
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __(sprintf('%s.model_plural', static::$languageFile));
    }
}
