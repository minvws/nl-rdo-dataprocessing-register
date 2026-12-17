<x-filament-panels::page>
    <div class="flex flex-col items-start gap-6 md:flex-row">
        <div class="flex w-full shrink-0 flex-col gap-6 md:w-80">
            @foreach ($this->getTabCounts() as $group => $counts)
                <section class="flex flex-col gap-2">
                    <h2 class="px-1 text-base font-semibold text-gray-950 dark:text-white">
                        {{ __($group) }}
                    </h2>

                    <x-filament::tabs vertical :label="__($group)">
                        @foreach ($counts as $tab => $count)
                            <x-filament::tabs.item
                                :active="$activeTab === $tab"
                                :badge="$count"
                                :badge-color="$count === 0 ? 'gray' : 'primary'"
                                wire:click="$set('activeTab', '{{ $tab }}')"
                            >
                                {{ __($tab . '.model_plural') }}
                            </x-filament::tabs.item>
                        @endforeach
                    </x-filament::tabs>
                </section>
            @endforeach
        </div>

        <div class="w-full min-w-0 flex-1">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
