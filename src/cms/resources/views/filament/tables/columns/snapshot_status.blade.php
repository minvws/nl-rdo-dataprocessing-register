@php
    use App\Facades\Snapshot as SnapshotFacade;
    use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
    use App\Models\States\Snapshot\Obsolete;
    $snapshots = $getRecord()->snapshots()
        ->whereNot('state', Obsolete::$name)
        ->orderBy('created_at', 'asc')
        ->get();
@endphp
    @foreach($snapshots as $snapshot)
        @php
            $badge = SnapshotFacade::getStatusBadge($snapshot);
        @endphp
        <x-filament::badge
            tag="a"
            :href="ViewSnapshot::getUrl(['record' => $snapshot])"
            :aria-label="__('snapshot.version_number', ['version' => $snapshot->version]) . ': ' . $badge['label']"
            :color="$badge['color']"
            tooltip="{{ DateFormat::toDate($snapshot->created_at) }}"
        >
            {{ $badge['label'] }}
        </x-filament::badge>
        &nbsp;
    @endforeach
