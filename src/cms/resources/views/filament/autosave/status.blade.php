@island('draft-autosave')
<div
    x-data="{
        saving: false,
        retryAt: 0,
        confirmationRequested: false,
        knownState: null,
        pollTimer: null,
        retryDelayMs: 60000,
        pollIntervalMs: @js(\App\Config\Config::integer('autosave.poll_interval_seconds') * 1000),

        init() {
            this.knownState = this.currentState()

            this.pollTimer = setInterval(() => this.tick(), this.pollIntervalMs)
        },

        destroy() {
            clearInterval(this.pollTimer)
        },

        onFormInput(event) {
            if ($wire.$el.contains(event.target)) {
                this.requestOverwriteConfirmation()
            }
        },

        onFormFocusOut(event) {
            if ($wire.$el.contains(event.target)) {
                this.tick()
            }
        },

        currentState() {
            return JSON.stringify($wire.data ?? null)
        },

        requestOverwriteConfirmation() {
            if (!this.awaitsOverwriteConfirmation() || this.confirmationRequested) {
                return
            }

            if (this.currentState() === this.knownState) {
                return
            }

            this.confirmationRequested = true
            $wire.mountAction('confirmDraftOverwrite')
        },

        awaitsOverwriteConfirmation() {
            return $wire.restorableDraftKey !== null
        },

        async tick() {
            if (this.saving || Date.now() < this.retryAt) {
                return
            }

            const state = this.currentState()

            if (state === this.knownState) {
                return
            }

            if (this.awaitsOverwriteConfirmation()) {
                this.requestOverwriteConfirmation()

                return
            }

            this.saving = true

            try {
                if (await $wire.$island('draft-autosave').saveDraft() === null) {
                    this.retryLater()
                } else {
                    this.knownState = state
                }
            } catch (error) {
                this.retryLater()
            } finally {
                this.saving = false
            }
        },

        retryLater() {
            this.retryAt = Date.now() + this.retryDelayMs
        },
    }"
    x-on:input.window.capture="onFormInput($event)"
    x-on:change.window.capture="onFormInput($event)"
    x-on:focusout.window.capture="onFormFocusOut($event)"
    x-on:draft-overwrite-confirmed.window="tick()"
    class="fi-draft-autosave"
>
    <div class="flex items-center gap-x-1.5 text-sm text-gray-500 dark:text-gray-400">
        <span x-cloak x-show="!saving && $wire.draftSavedMessage !== null" aria-hidden="true">
            <x-filament::icon icon="heroicon-m-check-circle" class="h-4 w-4 text-green-600 dark:text-green-400" />
        </span>

        <span x-cloak x-show="saving" aria-hidden="true">
            <x-filament::loading-indicator class="h-4 w-4" />
        </span>

        <span role="status" aria-live="polite" class="fi-draft-autosave-saved">{{ $draftSavedMessage }}</span>
    </div>
</div>
@endisland
