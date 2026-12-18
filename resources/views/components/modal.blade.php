@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl',
    'labelledBy' => null,
])

@php
$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
][$maxWidth];
@endphp

<div
    x-data="{
        show: @js($show),
        triggerElement: null,
        focusables() {
            let selector = 'a[href], button:not([disabled]), input:not([type=\'hidden\']):not([disabled]), textarea:not([disabled]), select:not([disabled]), details, [tabindex]:not([tabindex=\'-1\'])';
            return [...$el.querySelectorAll(selector)].filter(el => el.offsetParent !== null);
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) - 1 },
        openModal() {
            if (!this.show) {
                this.triggerElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
                this.show = true;
            }
        },
        closeModal() {
            if (this.show) {
                this.show = false;
            }
        },
    }"
    x-init="$watch('show', value => {
        if (value) {
            document.body.classList.add('overflow-y-hidden');
            {{ $attributes->has('focusable') ? '$nextTick(() => { const el = firstFocusable(); if (el) el.focus(); })' : '' }}
        } else {
            document.body.classList.remove('overflow-y-hidden');
            if (triggerElement && document.contains(triggerElement)) {
                const target = triggerElement;
                triggerElement = null;
                $nextTick(() => target.focus());
            } else {
                triggerElement = null;
            }
        }
    })"
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? openModal() : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? closeModal() : null"
    x-on:close.stop="closeModal()"
    x-on:keydown.escape.window="if (show) closeModal()"
    x-on:keydown.tab.prevent="if (show) { $event.shiftKey ? prevFocusable()?.focus() : nextFocusable()?.focus(); }"
    x-show="show"
    x-cloak
    class="fixed inset-0 overflow-y-auto px-4 py-6 sm:px-0 z-50 flex items-center justify-center"
    style="display: {{ $show ? 'flex' : 'none' }};"
>
    <div
        x-show="show"
        class="fixed inset-0 transform transition-opacity"
        x-on:click="closeModal()"
        aria-hidden="true"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <div class="absolute inset-0 bg-ink opacity-50"></div>
    </div>

    <div
        x-show="show"
        role="dialog"
        aria-modal="true"
        @if ($labelledBy) aria-labelledby="{{ $labelledBy }}" @endif
        class="relative z-10 w-full bg-paper border border-hairline rounded-card overflow-hidden transform transition-all {{ $maxWidth }} mx-auto"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 sm:scale-95"
    >
        {{ $slot }}
    </div>
</div>
