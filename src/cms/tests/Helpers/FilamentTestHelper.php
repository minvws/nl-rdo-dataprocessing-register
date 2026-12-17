<?php

declare(strict_types=1);

namespace Tests\Helpers;

use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Livewire\Features\SupportTesting\Testable;
use Webmozart\Assert\Assert;

use function array_column;
use function sprintf;

class FilamentTestHelper
{
    public static function createTestForm(?HasForms $component = null): Schema
    {
        if ($component === null) {
            $component = LivewireTestHelper::createTestFormComponent();
        }

        return Schema::make($component);
    }

    /**
     * @return array<string>
     */
    public static function getTableFilterOptionLabels(Testable $livewire, string $filterName): array
    {
        $options = $livewire->instance()->callSchemaComponentMethod(sprintf('tableFiltersForm.%s.values', $filterName), 'getOptionsForJs');
        Assert::isArray($options);

        return array_column($options, 'label');
    }
}
