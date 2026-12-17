<?php

declare(strict_types=1);

namespace App\Filament\Infolists\Snapshot;

use App\Enums\Authorization\Permission;
use App\Enums\PublicationState;
use App\Enums\Snapshot\SnapshotDataSection;
use App\Facades\Authorization;
use App\Facades\Snapshot as SnapshotFacade;
use App\Filament\Infolists\Components\SnapshotStateEntry;
use App\Filament\Infolists\Components\SnapshotUrlEntry;
use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Models\Contracts\Publishable;
use App\Models\Snapshot;
use App\Models\SnapshotTransition;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Established;
use App\Services\DateFormatService;
use App\Services\Snapshot\SnapshotDataMarkdownRenderer;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Webmozart\Assert\Assert;

use function __;
use function blank;
use function class_basename;
use function implode;
use function sprintf;
use function trans_choice;

class ViewSnapshotSections
{
    public static function progress(): Section
    {
        return Section::make(__('snapshot.workflow'))
            ->collapsible()
            ->schema([
                ViewEntry::make('snapshot_progress')
                    ->hiddenLabel()
                    ->view('filament.infolists.components.entries.snapshot_progress'),
            ]);
    }

    public static function approvals(): ViewEntry
    {
        return ViewEntry::make('snapshot_approvals')
            ->hiddenLabel()
            ->view('filament.infolists.components.entries.snapshot_approvals')
            ->visible(Authorization::hasPermission(Permission::SNAPSHOT_APPROVAL_VIEW));
    }

    private static function content(): Group
    {
        return Group::make([
            self::publicData(),
            self::privateData(),
        ])
            ->extraAttributes([
                'class' => 'snapshot-content flex flex-col overflow-y-auto',
                'x-data' => <<<'JS'
                    {
                        checkRead() {
                            if (this.$el.querySelector('.fi-section.fi-collapsed')) {
                                return;
                            }

                            if (this.$el.scrollTop + this.$el.clientHeight >= this.$el.scrollHeight - 8) {
                                window.snapshotContentRead = true;
                                this.$dispatch('snapshot-content-read');
                            }
                        },
                    }
                    JS,
                'x-init' => '$nextTick(() => checkRead())',
                'x-on:resize.window.debounce.100ms' => 'checkRead()',
                'x-on:scroll' => 'checkRead()',
                'x-on:click' => '$nextTick(() => checkRead())',
            ]);
    }

    public static function history(): Section
    {
        return Section::make(__('snapshot.history'))
            ->collapsible()
            ->collapsed()
            ->schema([
                ViewEntry::make('snapshot_transitions')
                    ->hiddenLabel()
                    ->view('filament.infolists.components.entries.snapshot_transitions')
                    ->visible(self::hasTransitions(...)),
                ViewEntry::make('snapshot_approval_logs')
                    ->hiddenLabel()
                    ->view('filament.infolists.components.entries.snapshot_approval_logs')
                    ->visible(self::showsApprovalLogs(...)),
            ])
            ->visible(static function (Snapshot $snapshot): bool {
                return self::hasTransitions($snapshot) || self::showsApprovalLogs($snapshot);
            });
    }

    private static function hasTransitions(Snapshot $snapshot): bool
    {
        return SnapshotTransition::where('snapshot_id', $snapshot->id)->exists();
    }

    private static function showsApprovalLogs(Snapshot $snapshot): bool
    {
        return Authorization::hasPermission(Permission::SNAPSHOT_APPROVAL_VIEW)
            && $snapshot->snapshotApprovalLogs()->exists();
    }

    /**
     * @param array<Action> $actions
     */
    public static function properties(array $actions): Section
    {
        return Section::make(__('snapshot.properties'))
            ->schema([
                TextEntry::make('snapshotSource')
                    ->label(static function (Snapshot $snapshot): string {
                        return __(sprintf('%s.model_singular', Str::snake(class_basename($snapshot->snapshot_source_type))));
                    })
                    ->state(static function (Snapshot $snapshot): ?string {
                        return $snapshot->snapshotSource?->getDisplayName();
                    })
                    ->url(static function (Snapshot $snapshot): ?string {
                        $snapshotSource = $snapshot->snapshotSource;
                        if ($snapshotSource === null) {
                            return null;
                        }

                        /** @var class-string<Resource> $resource */
                        $resource = Filament::getModelResource($snapshotSource);

                        return $resource::getGlobalSearchResultUrl($snapshotSource);
                    })
                    ->color('primary'),
                TextEntry::make('created_at')
                    ->label(__('snapshot.created_at'))
                    ->dateTime(DateFormatService::FORMAT_DATE_TIME, DateFormatService::getDisplayTimezone()),
                TextEntry::make('established_version')
                    ->label(__('snapshot.established_version'))
                    ->state(static function (Snapshot $snapshot): string {
                        $established = $snapshot->snapshotSource?->getLatestSnapshotWithState([Established::class]);
                        if ($established === null) {
                            return __('snapshot.no_established_version');
                        }
                        if ($established->id->equals($snapshot->id)) {
                            return __('snapshot.this_version');
                        }

                        return __('snapshot.version_number', ['version' => $established->version]);
                    })
                    ->url(static function (Snapshot $snapshot): ?string {
                        $established = $snapshot->snapshotSource?->getLatestSnapshotWithState([Established::class]);
                        if ($established === null || $established->id->equals($snapshot->id)) {
                            return null;
                        }

                        return ViewSnapshot::getUrl(['record' => $established]);
                    }),
                SnapshotStateEntry::make(),
                TextEntry::make('public_website')
                    ->label(__('snapshot.public_website'))
                    ->visible(static function (Snapshot $snapshot): bool {
                        return $snapshot->snapshotSource instanceof Publishable;
                    })
                    ->state(self::publicWebsiteState(...)),
                SnapshotUrlEntry::make(),
                Actions::make($actions)
                    ->key('snapshot_properties_actions'),
            ])
            ->collapsible();
    }

    private static function publicWebsiteState(Snapshot $snapshot): string
    {
        $snapshotSource = $snapshot->snapshotSource;
        Assert::isInstanceOf($snapshotSource, Publishable::class);

        $staticWebsiteSnapshotEntry = $snapshotSource
            ->getStaticWebsiteSnapshotEntries(new Collection([$snapshot->id->toString()]))
            ->first();

        if ($staticWebsiteSnapshotEntry !== null) {
            $start = DateFormatService::toDate($staticWebsiteSnapshotEntry->start_date);

            if ($staticWebsiteSnapshotEntry->end_date === null) {
                return __('snapshot.public_website_since', ['start' => $start]);
            }

            return __('snapshot.public_website_from_to', [
                'start' => $start,
                'end' => DateFormatService::toDate($staticWebsiteSnapshotEntry->end_date),
            ]);
        }

        if (
            $snapshot->state instanceof Established
            && $snapshotSource->getPublicationState() === PublicationState::SCHEDULED
        ) {
            return __('snapshot.public_website_scheduled');
        }

        return __('snapshot.public_website_not_published');
    }

    public static function publicData(): Section
    {
        return Section::make(__('snapshot.public_data'))
            ->icon('heroicon-o-globe-alt')
            ->collapsible()
            ->collapsed(self::isContentCollapsed(...))
            ->extraAttributes(['class' => 'snapshot-markdown'])
            ->schema([
                Callout::make(__('snapshot.not_published'))
                    ->info()
                    ->visible(self::hasNoPublicMarkdown(...)),
                TextEntry::make('snapshotData.public_markdown')
                    ->hidden(self::hasNoPublicMarkdown(...))
                    ->hiddenLabel()
                    ->formatStateUsing(
                        static function (Snapshot $snapshot, SnapshotDataMarkdownRenderer $snapshotDataMarkdownRenderer): string {
                            Assert::notNull($snapshot->snapshotData);

                            return $snapshotDataMarkdownRenderer->fromSnapshotMarkdown(
                                $snapshot,
                                $snapshot->snapshotData->public_markdown,
                                SnapshotDataSection::PUBLIC,
                            );
                        },
                    )
                    ->columnSpan(2)
                    ->markdown(),
            ]);
    }

    private static function hasNoPublicMarkdown(Snapshot $snapshot): bool
    {
        return blank($snapshot->snapshotData?->public_markdown);
    }

    public static function privateData(): Section
    {
        return Section::make(__('snapshot.private_data'))
            ->icon('heroicon-o-lock-closed')
            ->collapsible()
            ->collapsed(self::isContentCollapsed(...))
            ->extraAttributes(['class' => 'snapshot-markdown'])
            ->schema([
                TextEntry::make('snapshotData.private_markdown')
                    ->hiddenLabel()
                    ->formatStateUsing(
                        static function (Snapshot $snapshot, SnapshotDataMarkdownRenderer $snapshotDataMarkdownRenderer): string {
                            Assert::notNull($snapshot->snapshotData);

                            return $snapshotDataMarkdownRenderer->fromSnapshotMarkdown(
                                $snapshot,
                                $snapshot->snapshotData->private_markdown,
                                SnapshotDataSection::PRIVATE,
                            );
                        },
                    )
                    ->columnSpan(2)
                    ->markdown(),
            ]);
    }

    public static function relatedSnapshotSources(): Section
    {
        return Section::make(static function (Snapshot $snapshot): HtmlString {
            $total = $snapshot->relatedSnapshotSources()->count();
            $unestablished = $snapshot->relatedSnapshotSourcesWithoutEstablishedSnapshot()->count();

            return new HtmlString(Blade::render(
                <<<'BLADE'
                    {{ $title }}
                    <x-filament::badge :color="$color" class="ms-2 inline-flex align-middle">{{ $label }}</x-filament::badge>
                    BLADE,
                [
                    'title' => __('snapshot.related_snapshot_sources'),
                    'color' => $unestablished === 0 ? 'success' : 'warning',
                    'label' => __('snapshot.related_established_count', ['established' => $total - $unestablished, 'total' => $total]),
                ],
            ));
        })
            ->extraAttributes(['class' => 'register-related-records'])
            ->collapsible()
            ->collapsed(static function (Snapshot $snapshot): bool {
                return self::showsEstablishAction($snapshot)
                    && !$snapshot->relatedSnapshotSourcesWithoutEstablishedSnapshot()->exists();
            })
            ->schema([
                ViewEntry::make('related_snapshot_sources')
                    ->hiddenLabel()
                    ->view('filament.infolists.components.entries.snapshot_related_snapshot_sources'),
            ])
            ->visible(self::hasRelatedSnapshotSources(...));
    }

    public static function replacementHelp(Snapshot $snapshot): ?string
    {
        if (!self::hasRelatedSnapshotSources($snapshot)) {
            return null;
        }

        return __('snapshot.markdown_replacement_help');
    }

    public static function hasRelatedSnapshotSources(Snapshot $snapshot): bool
    {
        return $snapshot->relatedSnapshotSources()->exists();
    }

    public static function contentWithApproval(?ViewEntry $reviewActions = null): Section
    {
        $canSign = Authorization::hasPermission(Permission::SNAPSHOT_APPROVAL_UPDATE_PERSONAL);

        return Section::make()
            ->extraAttributes(['class' => 'snapshot-sign'])
            ->schema([
                self::content(),
            ])
            ->footer(static function (Snapshot $record) use ($canSign, $reviewActions): array {
                if ($reviewActions !== null) {
                    return [$reviewActions];
                }

                return $canSign && SnapshotFacade::canBeSigned($record) ? [SnapshotApprovalButtons::make()] : [];
            });
    }

    public static function showsEstablishAction(Snapshot $snapshot): bool
    {
        return $snapshot->state instanceof Approved
            && Authorization::hasPermission(Permission::SNAPSHOT_STATE_TO_ESTABLISHED);
    }

    public static function approveNotReadyNotice(): Callout
    {
        return self::notReadyNotice(__('snapshot.approve_not_ready'), false)
            ->visible(static function (Snapshot $snapshot): bool {
                return !SnapshotFacade::isReadyToApprove($snapshot);
            });
    }

    public static function establishNotReadyNotice(): Callout
    {
        return self::notReadyNotice(__('snapshot.establish_not_ready'), true)
            ->visible(static function (Snapshot $snapshot): bool {
                return !SnapshotFacade::isReadyToEstablish($snapshot);
            });
    }

    private static function notReadyNotice(string $heading, bool $requiresSignatures): Callout
    {
        return Callout::make($heading)
            ->warning()
            ->description(static function (Snapshot $snapshot) use ($requiresSignatures): string {
                $total = SnapshotFacade::countTotal($snapshot);
                $approved = SnapshotFacade::countApproved($snapshot);
                $unestablishedCount = $snapshot->relatedSnapshotSourcesWithoutEstablishedSnapshot()->count();

                $messages = [];
                if ($requiresSignatures && $total === 0) {
                    $messages[] = __('snapshot_transition.establish.approvals_missing');
                }
                if ($requiresSignatures && $total > 0 && $approved < $total) {
                    $messages[] = __('snapshot_transition.establish.approvals_incomplete', ['approved' => $approved, 'total' => $total]);
                }
                if ($unestablishedCount > 0) {
                    $messages[] = trans_choice('snapshot_transition.establish.related_snapshot_sources_not_approved', $unestablishedCount);
                }

                return implode(' ', $messages);
            });
    }

    private static function isContentCollapsed(Snapshot $snapshot): bool
    {
        return self::showsEstablishAction($snapshot) || SnapshotApprovalButtons::isSignedByCurrentUser($snapshot);
    }
}
