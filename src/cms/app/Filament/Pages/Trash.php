<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Actions\RestoreRecordAction;
use App\Filament\NavigationGroups\NavigationGroup;
use App\Filament\Tables\Columns\EntityNumber;
use App\Models\Algorithm\AlgorithmRecord;
use App\Models\Avg\AvgProcessorProcessingRecord;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\ContactPerson;
use App\Models\Contracts\EntityNumerable;
use App\Models\DataBreachRecord;
use App\Models\Document;
use App\Models\Organisation;
use App\Models\Processor;
use App\Models\Receiver;
use App\Models\Responsible;
use App\Models\System;
use App\Models\Tag;
use App\Models\Wpg\WpgProcessingRecord;
use App\Services\DateFormatService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Gate;
use Webmozart\Assert\Assert;

use function __;
use function abort_unless;
use function array_filter;
use function array_key_exists;
use function array_key_first;
use function array_map;
use function array_merge;
use function array_values;
use function in_array;
use function is_subclass_of;

class Trash extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trash';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'trash';
    protected string $view = 'filament.pages.trash';

    public string $activeTab = '';

    public static function canAccess(): bool
    {
        return self::restorableTabGroups() !== [];
    }

    public static function getNavigationGroup(): ?string
    {
        return __(NavigationGroup::ORGANISATION->value);
    }

    public static function getNavigationLabel(): string
    {
        return __('general.trash');
    }

    public function getTitle(): string
    {
        return __('general.trash');
    }

    public function mount(): void
    {
        $this->activeTab = (string) array_key_first(array_merge(...array_values(self::restorableTabGroups())));
    }

    /**
     * @return array<string, array<string, int>>
     */
    public function getTabCounts(): array
    {
        return array_map(
            fn (array $tabs): array => array_map(fn (string $model): int => $this->trashedQuery($model)->count(), $tabs),
            self::restorableTabGroups(),
        );
    }

    public function updatedActiveTab(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        $tabs = array_merge(...array_values(self::restorableTabGroups()));
        abort_unless(array_key_exists($this->activeTab, $tabs), 404);
        $model = $tabs[$this->activeTab];
        $titleColumn = in_array($model, [System::class, Receiver::class], true) ? 'description' : 'name';

        return $table
            ->query($this->trashedQuery($model))
            ->recordUrl(self::viewUrl(...))
            ->columns([
                EntityNumber::make()
                    ->visible(is_subclass_of($model, EntityNumerable::class)),
                TextColumn::make($titleColumn)
                    ->label(__('general.name'))
                    ->state(RestoreRecordAction::title(...))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('deleted_at')
                    ->label(__('general.deleted_at'))
                    ->dateTime(DateFormatService::FORMAT_DATE_TIME, DateFormatService::getDisplayTimezone())
                    ->sortable(),
            ])
            ->defaultSort('deleted_at', 'desc')
            ->emptyStateHeading(__('general.trash_empty_heading'))
            ->recordActions([
                RestoreRecordAction::make()
                    ->successNotification(
                        static fn (Notification $notification, Model $record): Notification => $notification->actions([
                            Action::make('view')
                                ->label(__('filament-actions::view.single.label'))
                                ->url(self::viewUrl($record))
                                ->button(),
                        ]),
                    ),
            ]);
    }

    /**
     * @return array<string, array<string, class-string<Model>>>
     */
    private static function restorableTabGroups(): array
    {
        $groups = [
            'processing_record.model_plural' => [
                'avg_responsible_processing_record' => AvgResponsibleProcessingRecord::class,
                'avg_processor_processing_record' => AvgProcessorProcessingRecord::class,
                'wpg_processing_record' => WpgProcessingRecord::class,
                'algorithm_record' => AlgorithmRecord::class,
                'data_breach_record' => DataBreachRecord::class,
            ],
            'navigation.management' => [
                'system' => System::class,
                'processor' => Processor::class,
                'receiver' => Receiver::class,
                'contact_person' => ContactPerson::class,
                'responsible' => Responsible::class,
                'document' => Document::class,
                'tag' => Tag::class,
            ],
        ];

        $groups = array_map(
            static fn (array $tabs): array => array_filter(
                $tabs,
                static fn (string $model): bool => Gate::allows('viewAny', $model) && Gate::allows('restoreAny', $model),
            ),
            $groups,
        );

        return array_filter($groups, static fn (array $tabs): bool => $tabs !== []);
    }

    private static function viewUrl(Model $record): string
    {
        $resource = Filament::getModelResource($record);
        Assert::subclassOf($resource, Resource::class);

        return $resource::getUrl('view', ['record' => $record]);
    }

    /**
     * @param class-string<Model> $model
     *
     * @return Builder<Model>
     */
    private function trashedQuery(string $model): Builder
    {
        $organisation = Filament::getTenant();
        Assert::isInstanceOf($organisation, Organisation::class);

        return $model::query()
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->whereNotNull('deleted_at')
            ->where('organisation_id', $organisation->id);
    }
}
