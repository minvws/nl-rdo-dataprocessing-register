@php
    use App\Facades\Snapshot as SnapshotFacade;
    use App\Models\States\Snapshot\Approved;
    use App\Models\States\Snapshot\Established;
    use App\Models\States\Snapshot\InReview;
    use App\Models\States\Snapshot\Obsolete;

    $snapshot = $getRecord();
    $approved = SnapshotFacade::countApproved($snapshot);
    $total = SnapshotFacade::countTotal($snapshot);

    $steps = ['approve', 'invite', 'sign', 'establish'];
    $stepIndex = array_flip($steps);

    $currentStep = match (true) {
        $snapshot->state instanceof InReview => $stepIndex['approve'],
        $snapshot->state instanceof Approved && $total === 0 => $stepIndex['invite'],
        $snapshot->state instanceof Approved && !SnapshotFacade::isApproved($snapshot) => $stepIndex['sign'],
        $snapshot->state instanceof Approved => $stepIndex['establish'],
        $snapshot->state instanceof Established => count($steps),
        default => null,
    };
@endphp

<div>
    @if ($snapshot->state instanceof Obsolete)
        <x-filament::callout
            color="gray"
            icon="heroicon-o-information-circle"
            :heading="__('snapshot.workflow_obsolete')"
        />
    @else
        <ol class="relative ms-3 border-s border-gray-200 dark:border-gray-700">
            @foreach ($steps as $index => $step)
                @php
                    $isDone = $currentStep !== null && $index < $currentStep;
                    $isCurrent = $index === $currentStep;
                @endphp
                <li class="mb-5 ms-6 last:mb-0" @if ($isCurrent) aria-current="step" @endif>
                    <span
                        @class([
                            'absolute -start-3 flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold ring-4 ring-white dark:ring-gray-900',
                            'bg-primary-600 text-white' => $isDone || $isCurrent,
                            'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' => !$isDone && !$isCurrent,
                        ])
                    >
                        @if ($isDone)
                            <x-filament::icon icon="heroicon-m-check" class="h-4 w-4" />
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                    <p
                        @class([
                            'text-sm leading-6',
                            'font-semibold text-primary-600 dark:text-primary-400' => $isCurrent,
                            'text-gray-950 dark:text-white' => $isDone,
                            'text-gray-500 dark:text-gray-400' => !$isDone && !$isCurrent,
                        ])
                    >
                        {{ __('snapshot.workflow_' . $step) }}
                    </p>
                    @if ($step === 'sign' && $total > 0)
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ trans_choice('snapshot.workflow_signed', $total, ['approved' => $approved, 'total' => $total]) }}
                        </p>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</div>
