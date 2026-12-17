<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource\Pages;

use App\Filament\Pages\ProcessingRecordEditRecord;
use App\Filament\Resources\AlgorithmRecordResource;
use App\Filament\Resources\Pages\Concerns\HasDraftAutosave;
use App\Models\Algorithm\AlgorithmRecord;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Webmozart\Assert\Assert;

use function __;
use function array_fill_keys;

class EditAlgorithmRecord extends ProcessingRecordEditRecord
{
    use HasDraftAutosave;

    protected static string $resource = AlgorithmRecordResource::class;

    #[Locked]
    public bool $notImpactfulConfirmed = false;

    public function confirmNotImpactfulAction(): Action
    {
        return Action::make('confirmNotImpactful')
            ->requiresConfirmation()
            ->modalHeading(__('algorithm_record.not_impactful_confirm_heading'))
            ->modalDescription(__('algorithm_record.not_impactful_confirm_description'))
            ->modalSubmitActionLabel(__('algorithm_record.not_impactful_confirm_submit'))
            ->modalCancelAction(false)
            ->modalCloseButton(false)
            ->closeModalByClickingAway(false)
            ->closeModalByEscaping(false)
            ->extraModalFooterActions([
                Action::make('keepImpactful')
                    ->label(__('algorithm_record.not_impactful_confirm_cancel'))
                    ->color('gray')
                    ->action(function (): void {
                        $this->data['impact_with_consequences'] = true;
                        $this->data['impact_more_algorithms_applied'] = true;
                        $this->data['impact_effect_on_outcome'] = true;
                    })
                    ->cancelParentActions(),
            ])
            ->action(function (): void {
                $this->notImpactfulConfirmed = true;
            });
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $isImpactful = AlgorithmRecord::impactAnswersAreAllYes(
            $data['impact_with_consequences'] ?? null,
            $data['impact_more_algorithms_applied'] ?? null,
            $data['impact_effect_on_outcome'] ?? null,
        );

        if (!$this->notImpactfulConfirmed || $isImpactful) {
            return $data;
        }

        $cleared = array_fill_keys([
            'resp_goal_and_impact',
            'resp_considerations',
            'resp_human_intervention',
            'resp_risk_analysis',
            'resp_legal_base_title',
            'resp_legal_base',
            'resp_legal_base_link',
            'resp_processor_registry_link',
            'resp_impact_tests',
            'resp_impact_test_links',
            'resp_impact_tests_description',
            'oper_data_title',
            'oper_data',
            'oper_links',
            'oper_technical_operation',
            'oper_supplier',
            'oper_source_code_link',
            'meta_lang',
            'algorithm_meta_schema_id',
            'meta_date_of_development',
            'meta_national_id',
            'meta_source_id',
            'meta_tags',
            'source_link',
        ], null);

        $this->data = [...$this->data ?? [], ...$cleared, 'document_id' => []];

        return [...$data, ...$cleared];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record = parent::handleRecordUpdate($record, $data);
        Assert::isInstanceOf($record, AlgorithmRecord::class);

        if ($this->notImpactfulConfirmed && !$record->isImpactful()) {
            $record->documents()->detach();
        }

        $this->notImpactfulConfirmed = false;

        return $record;
    }
}
