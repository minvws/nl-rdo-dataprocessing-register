<x-snapshot-read-gate :hint="__('snapshot.review_read_first')">
    {{ $getAction('snapshot_transition_to_approved') }}
</x-snapshot-read-gate>
