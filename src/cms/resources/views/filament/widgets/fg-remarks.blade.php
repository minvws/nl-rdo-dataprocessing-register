<x-filament-widgets::widget>
    <x-filament::section
        collapsible
        :collapsed="blank($this->data['body'] ?? null)"
    >
        <x-slot name="heading">
            <span class="inline-flex items-center gap-x-2 font-semibold">
                {{ __('general.fg_remarks') }}

                <x-filament::badge color="gray">
                    {{ __('general.fg_remarks_visibility') }}
                </x-filament::badge>
            </span>
        </x-slot>

        <form wire:submit="submit" novalidate>
            {{ $this->form }}

            <x-filament::button type="submit" class="mt-3">
                {{ __('general.fg_remarks_save') }}
            </x-filament::button>
        </form>
    </x-filament::section>
</x-filament-widgets::widget>
