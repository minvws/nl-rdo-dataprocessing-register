@props(['hint', 'read' => false])

<div
    x-data="{ read: @js($read) || (window.snapshotContentRead ?? false) }"
    x-on:snapshot-content-read.window="read = true"
    class="flex w-full flex-wrap items-center justify-between gap-3"
>
    <div class="text-sm">
        {{ $info ?? '' }}
        <p x-show="! read" class="flex items-center gap-2 text-warning-600 dark:text-warning-400">
            <x-filament::icon icon="heroicon-m-exclamation-triangle" class="h-5 w-5 shrink-0" />
            {{ $hint }}
        </p>
    </div>
    <div
        class="flex gap-2"
        x-bind:inert="! read"
        x-bind:class="{ 'opacity-50 pointer-events-none': ! read }"
    >
        {{ $slot }}
    </div>
</div>
