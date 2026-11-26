<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use Filament\Schemas\Components\Wizard;

use function array_values;

class ProcessingRecordWizard extends Wizard
{
    protected string $view = 'filament.forms.components.processing-record-wizard';

    protected bool $isStepStatusFromForm = false;

    public function stepStatusFromForm(): static
    {
        $this->isStepStatusFromForm = true;

        return $this;
    }

    public function getStepStatus(int $index): string
    {
        $step = $this->getStatusSteps()[$index] ?? null;
        if (!$step instanceof ProcessingRecordStep) {
            return 'empty';
        }

        return match (true) {
            !$step->hasRequiredFieldsFilled() => 'incomplete',
            $step->hasAnyFieldFilled() => 'complete',
            default => 'empty',
        };
    }

    /**
     * @return array<int, mixed>
     */
    private function getStatusSteps(): array
    {
        $wizard = $this;

        if ($this->isStepStatusFromForm) {
            $wizard = null;
            foreach ($this->getLivewire()->getSchema('form')?->getFlatComponents() ?? [] as $component) {
                if ($component instanceof self) {
                    $wizard = $component;
                    break;
                }
            }
        }

        return array_values($wizard?->getChildSchema()?->getComponents() ?? []);
    }
}
