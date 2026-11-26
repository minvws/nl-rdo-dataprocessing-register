<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

use function array_keys;
use function array_map;
use function array_values;

class ProcessingRecordLayout
{
    /**
     * @param array<string, array<Component>> $steps
     * @param array<string, Closure> $visibility
     */
    public static function steps(array $steps, array $visibility = []): ProcessingRecordWizard
    {
        return ProcessingRecordWizard::make()
            ->schema(array_map(static function (string $label, array $schema) use ($visibility): ProcessingRecordStep {
                return ProcessingRecordStep::make($label)
                    ->schema(self::withStepIntro($schema))
                    ->visible($visibility[$label] ?? true);
            }, array_keys($steps), array_values($steps)))
            ->skippable()
            ->persistStepInQueryString()
            ->columnSpanFull();
    }

    /**
     * @param array<Component> $schema
     *
     * @return array<Component>
     */
    private static function withStepIntro(array $schema): array
    {
        return ($schema[0] ?? null) instanceof StepIntro ? $schema : [StepIntro::make(), ...$schema];
    }

    /**
     * @param array<string, array<Component>> $steps
     * @param array<string, Closure> $visibility
     *
     * @return array<Section>
     */
    public static function sections(array $steps, array $visibility = []): array
    {
        return array_map(static function (string $label, array $schema) use ($visibility): Section {
            return Section::make($label)
                ->schema($schema)
                ->visible($visibility[$label] ?? true)
                ->compact()
                ->aside();
        }, array_keys($steps), array_values($steps));
    }
}
