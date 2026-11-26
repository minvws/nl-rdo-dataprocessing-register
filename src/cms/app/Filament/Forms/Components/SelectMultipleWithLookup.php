<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Facades\Authentication;
use App\Filament\TenantScoped;
use App\Rules\CurrentOrganisation;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough;
use InvalidArgumentException;
use Webmozart\Assert\Assert;

class SelectMultipleWithLookup extends Select
{
    public static function makeForRelationship(
        string $name,
        string $relationshipName,
        string $model,
        string $titleAttribute,
    ): static {
        return parent::make($name)
            ->relationship($relationshipName, $titleAttribute, TenantScoped::getAsClosure())
            ->multiple()
            ->rules([CurrentOrganisation::forModel($model)])
            ->searchable([$titleAttribute])
            ->preload();
    }

    /**
     * @param array<Component>|Closure(Select): array<Component> $formSchema a closure receives the select the option is created for
     */
    public static function makeForRelationshipWithCreate(
        string $name,
        string $relationshipName,
        string $model,
        array|Closure $formSchema,
        string $titleAttribute,
    ): static {
        return parent::make($name)
            ->relationship($relationshipName, $titleAttribute, TenantScoped::getAsClosure())
            ->createOptionForm(static function (Select $component) use ($formSchema): array {
                return [
                    ...($formSchema instanceof Closure ? $formSchema($component) : $formSchema),
                    Hidden::make('organisation_id')
                        ->default(Authentication::organisation()->id->toString()),
                ];
            })
            ->createOptionUsing(static function (Select $component, array $data, Schema $schema): string {
                Assert::isMap($data);
                $relationship = self::getEloquentRelationship($component);

                $record = $relationship->getRelated();
                $record->fill($data);
                $record->save();

                $schema->model($record)->saveRelationships();

                $key = $record->getRouteKey();
                Assert::string($key);

                return $key;
            })
            ->rules([CurrentOrganisation::forModel($model)])
            ->multiple()
            ->searchable([$titleAttribute])
            ->preload();
    }

    /**
     * The Select::getRelationship()-method signature contains an "unknown"-class as possible return value. I created a PR to add it to
     * filament as a dependency (https://github.com/filamentphp/filament/pull/16174) but this was not accepted.
     * This method makes sure only Eloquent-relations can be returned.
     *
     * @return BelongsTo<Model, Model>|BelongsToMany<Model, Model>|HasOneOrMany<Model, Model, Collection<array-key, Model>>|HasOneOrManyThrough<Model, Model, Model, Collection<array-key, Model>>
     *
     * @codeCoverageIgnore
     */
    private static function getEloquentRelationship(Select $component): BelongsTo|BelongsToMany|HasOneOrMany|HasOneOrManyThrough
    {
        $relationship = $component->getRelationship();

        if (
            $relationship instanceof BelongsTo
            || $relationship instanceof BelongsToMany
            || $relationship instanceof HasOneOrMany
            || $relationship instanceof HasOneOrManyThrough
        ) {
            return $relationship;
        }

        throw new InvalidArgumentException('unsupported relation type');
    }
}
