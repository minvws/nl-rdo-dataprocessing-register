@php
    use App\Facades\Snapshot as SnapshotFacade;
    use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
@endphp

<ul role="list" class="-my-2 divide-y divide-gray-200 dark:divide-white/10">
    @foreach ($snapshots as $snapshot)
        <li>
            <a
                href="{{ ViewSnapshot::getUrl(['record' => $snapshot]) }}"
                class="flex items-center justify-between gap-2 py-2 text-sm font-medium text-gray-950 hover:underline focus-visible:underline dark:text-white"
            >
                {{ __('snapshot.version_number', ['version' => $snapshot->version]) }}
                @php
                    $badge = SnapshotFacade::getStatusBadge($snapshot);
                @endphp
                <x-filament::badge :color="$badge['color']" size="sm">
                    {{ $badge['label'] }}
                </x-filament::badge>
            </a>
        </li>
    @endforeach
</ul>
