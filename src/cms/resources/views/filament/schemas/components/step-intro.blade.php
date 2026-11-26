@php
    $parent = $getContainer()->getParentComponent();
    $isSection = $parent instanceof \Filament\Schemas\Components\Section;
    $content = $getContent();
    $id = $getContentId();
@endphp

@if (! ($isSection && $content === ''))
    <div x-data="{ open: false }" @class(['flex flex-col gap-5', '-mb-3' => $isSection])>
        <div
            @class([
                'flex items-center gap-4',
                'justify-end' => $isSection,
                '-mx-6 -mt-6 min-h-15 justify-between border-b border-gray-200 px-6 py-3 dark:border-white/10' => ! $isSection,
            ])
        >
            @unless ($isSection)
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $parent?->getLabel() }}</h2>
            @endunless

            @if ($content !== '')
                <x-filament::button
                    color="gray"
                    icon="heroicon-o-information-circle"
                    x-on:click="open = ! open"
                    x-bind:aria-expanded="open"
                    :aria-controls="$id"
                >
                    {{ __('general.more_information') }}
                </x-filament::button>
            @endif
        </div>

        @if ($content !== '')
            <div id="{{ $id }}" x-show="open" x-cloak class="rounded-lg bg-gray-50 p-4 text-sm dark:bg-white/5">
                {!! $content !!}
            </div>
        @endif
    </div>
@endif
