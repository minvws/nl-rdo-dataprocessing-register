@php use App\Enums\Snapshot\SnapshotApprovalLogMessageType; @endphp
<div>
    @if($snapshot->snapshotApprovalLogs->isNotEmpty())
        <section
            class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <header class="fi-section-header px-6 py-4">
                <h3 class="fi-section-header-heading text-base font-semibold text-gray-950 dark:text-white">
                    {{ __('snapshot.history_approvals') }}
                </h3>
            </header>
            <div class="fi-section-content-ctn border-t border-gray-200 dark:border-white/10">
                <div class="fi-section-content p-6">
                    <ol class="relative ms-1.5 border-s border-gray-200 dark:border-gray-700">
                        @foreach($snapshot->snapshotApprovalLogs->sortByDesc('created_at') as $state)
                            @php($isUpdate = $state->message['type'] === SnapshotApprovalLogMessageType::APPROVAL_UPDATE->value)
                            <li class="mb-6 ms-4 last:mb-0">
                                <div @class([
                                    'absolute -start-1.5 mt-1.5 h-3 w-3 rounded-full border border-white dark:border-gray-900',
                                    'bg-gray-700 dark:bg-white' => $isUpdate,
                                    'bg-gray-200 dark:bg-gray-700' => !$isUpdate,
                                ])></div>
                                <time class="block text-xs text-gray-500 dark:text-gray-400">
                                    {{ DateFormat::toDateTime($state->created_at) }} - {{ $state->user->name }}
                                </time>
                                @if ($isUpdate)
                                    <p class="text-sm font-semibold text-gray-950 dark:text-white">
                                        {{ __(sprintf('snapshot_approval_status.%s', $state->message['status'])) }}
                                    </p>
                                    @if (filled($state->message['notes'] ?? null))
                                        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $state->message['notes'] }}</p>
                                    @endif
                                @else
                                    <p class="text-sm text-gray-600 dark:text-gray-300">
                                        {{ __(sprintf('snapshot_approval_log.%s', $state->message['type'])) }}
                                        voor: {{ $state->message['assigned_to'] }}
                                    </p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>
    @endif
</div>
