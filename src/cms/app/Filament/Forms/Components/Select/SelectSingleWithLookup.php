<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components\Select;

use App\Enums\Authorization\Permission;
use App\Facades\Authentication;
use App\Facades\Authorization;
use App\Filament\Forms\FormHelper;
use App\Filament\TenantScoped;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Webmozart\Assert\Assert;

use function array_keys;

class SelectSingleWithLookup extends Select
{
    /**
     * @param class-string<Model> $relatedModel
     */
    public static function makeWithDisabledOptions(
        string $name,
        string $relationshipName,
        string $relatedModel,
        string $relatedField,
    ): static {
        /** @var Collection<int, string> $disabled */
        $disabled = $relatedModel::select('id')
            ->where('enabled', false)
            ->whereBelongsTo(Authentication::organisation())
            ->get()
            ->pluck('id');

        return parent::make($name)
            ->required()
            ->relationship($relationshipName, $relatedField, TenantScoped::getAsClosure())
            ->in(static function (SelectSingleWithLookup $select): array {
                return array_keys($select->getEnabledOptions());
            })
            ->visible(Authorization::hasPermission(Permission::LOOKUP_LIST_VIEW))
            ->createOptionForm([
                TextInput::make($relatedField)
                    ->required(),
                Hidden::make('enabled')
                    ->default(true),
            ])
            ->createOptionAction(static function (Action $action): Action {
                return $action->authorize(Authorization::hasPermission(Permission::LOOKUP_LIST_CREATE));
            })
            ->createOptionUsing(static function (array $data) use ($relatedModel): string {
                Assert::isMap($data);

                $key = $relatedModel::create(FormHelper::addOrganisation($data))->getRouteKey();
                Assert::string($key);

                return $key;
            })
            ->disableOptionWhen(static function (string $value) use ($disabled): bool {
                return $disabled->contains($value);
            });
    }
}
