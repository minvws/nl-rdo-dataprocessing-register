<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Radio;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Wizard\Step;

use function array_all;
use function array_any;
use function array_merge;
use function blank;

class ProcessingRecordStep extends Step
{
    /**
     * Returns whether every required field in this step has been filled.
     *
     * This intentionally does not perform validation, rules are not evaluated.
     */
    public function hasRequiredFieldsFilled(): bool
    {
        return array_all(
            $this->getActiveFields(),
            static fn (Field $field): bool => !$field->isRequired() || self::isFilled($field),
        );
    }

    public function hasAnyFieldFilled(): bool
    {
        return array_any(
            $this->getActiveFields(),
            static fn (Field $field): bool => self::isFilled($field),
        );
    }

    /**
     * @return array<Field>
     */
    private function getActiveFields(): array
    {
        return $this->collectActiveFields($this->getChildSchema()?->getComponents() ?? []);
    }

    /**
     * @param array<Action|ActionGroup|Component> $components
     *
     * @return array<Field>
     */
    private function collectActiveFields(array $components): array
    {
        $fields = [];

        foreach ($components as $component) {
            if (!$component instanceof Component) {
                continue;
            }

            foreach ($component->getChildSchemas() as $container) {
                $fields = array_merge($fields, $this->collectActiveFields($container->getComponents()));
            }

            if ($component instanceof Field && !$component->isHidden() && !$component->isDisabled()) {
                $fields[] = $component;
            }
        }

        return $fields;
    }

    private static function isFilled(Field $field): bool
    {
        $state = $field->getState();

        return !blank($state) && ($state !== false || $field instanceof Radio);
    }
}
