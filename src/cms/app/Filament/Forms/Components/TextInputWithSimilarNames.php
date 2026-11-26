<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Facades\Authentication;
use App\Services\NameSimilarityService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Webmozart\Assert\Assert;

use function __;
use function array_unique;
use function array_values;
use function implode;
use function sprintf;

class TextInputWithSimilarNames extends TextInput
{
    /**
     * Warns below the input about records of the model within the current organisation that have a similar name.
     * Inside the create-option modal of a select, each similar record is offered as a choice instead of creating a new one.
     *
     * @param class-string<Model> $model
     * @param string $translationPrefix the lang file that holds the "similar_names" and "use_similar_name" messages
     */
    public static function makeForModel(string $name, string $model, string $translationPrefix, ?Select $createOptionSelect = null): static
    {
        return static::make($name)
            ->live(onBlur: true)
            ->belowContent(
                static function (?string $state, ?Model $record) use ($name, $model, $translationPrefix, $createOptionSelect): ?array {
                    $similarNames = self::getSimilarNames($name, $model, (string) $state, $record);
                    if ($similarNames === []) {
                        return null;
                    }

                    if ($createOptionSelect === null) {
                        return [
                            self::makeWarning(
                                __(sprintf('%s.similar_names', $translationPrefix), ['names' => implode(', ', $similarNames)]),
                            ),
                        ];
                    }

                    $components = [self::makeWarning(__(sprintf('%s.use_similar_name', $translationPrefix)))];
                    foreach ($similarNames as $key => $similarName) {
                        $components[] = self::makeUseExistingAction($createOptionSelect, $key, $similarName);
                    }

                    return $components;
                },
            );
    }

    private static function makeWarning(string $message): Text
    {
        return Text::make($message)
            ->color('warning')
            ->icon(Heroicon::OutlinedExclamationTriangle);
    }

    /**
     * Adds the existing record to the select and closes the create-option modal.
     */
    private static function makeUseExistingAction(Select $select, string $key, string $label): Action
    {
        return Action::make('useExisting')
            ->label($label)
            ->link()
            ->arguments(['key' => $key])
            ->cancelParentActions()
            ->action(static function (array $arguments) use ($select): void {
                $key = $arguments['key'] ?? null;
                Assert::string($key);
                $state = Arr::wrap($select->getState());
                Assert::allString($state);

                $select->state(array_values(array_unique([...$state, $key])));
                $select->callAfterStateUpdated();
                $select->refreshSelectedOptionLabel();
            });
    }

    /**
     * @param class-string<Model> $model
     *
     * @return array<string, string> similar names keyed by record id
     */
    private static function getSimilarNames(string $attribute, string $model, string $name, ?Model $record): array
    {
        $query = $model::query()
            ->where('organisation_id', Authentication::organisation()->id->toString())
            ->whereNotNull($attribute)
            ->orderBy($attribute);
        if ($record instanceof $model) {
            $query->whereKeyNot($record->getKey());
        }

        /** @var array<string, string> $existingNames */
        $existingNames = $query->pluck($attribute, 'id')->all();

        return NameSimilarityService::findSimilar($name, $existingNames);
    }
}
