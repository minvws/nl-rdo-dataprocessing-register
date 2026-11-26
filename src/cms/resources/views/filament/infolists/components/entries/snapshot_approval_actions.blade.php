@php
    use App\Enums\Snapshot\SnapshotApprovalStatus;
    use App\Filament\Infolists\Snapshot\SnapshotApprovalButtons;

    $approval = SnapshotApprovalButtons::getCurrentUserApproval($getRecord());
    $isReviewed = $approval?->status->isSigned() ?? false;
@endphp

<x-snapshot-read-gate :hint="__('snapshot_approval.read_first')" :read="$isReviewed">
    <x-slot:info>
        @if ($isReviewed)
            <p class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                <x-filament::badge :color="$approval->status === SnapshotApprovalStatus::APPROVED ? 'success' : 'danger'">
                    {{ __(sprintf('snapshot_approval_status.%s', $approval->status->value)) }}
                </x-filament::badge>
                {{ __('snapshot_approval.reviewed_at') }} {{ DateFormat::toDateTime($approval->updated_at) }}
            </p>
        @endif
        @if ($approval === null)
            <p class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                <x-filament::icon icon="heroicon-m-information-circle" class="h-5 w-5 shrink-0 text-info-500" />
                {{ __('snapshot_approval.not_invited') }}
            </p>
        @endif
    </x-slot:info>

    @if ($getAction('snapshot_approval_decline_action')->isVisible())
        {{ $getAction('snapshot_approval_decline_action') }}
    @endif
    @if ($getAction('snapshot_approval_approve_action')->isVisible())
        {{ $getAction('snapshot_approval_approve_action') }}
    @endif
</x-snapshot-read-gate>
