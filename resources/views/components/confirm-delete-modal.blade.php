@props([
    'name',
    'title' => 'Konfirmasi Hapus Data',
    'warning' => 'Tindakan ini bersifat permanen dan data yang dihapus tidak dapat dikembalikan.',
    'confirmLabel' => 'Ya, Hapus',
    'cancelLabel' => 'Batal',
])

<div
    x-data="{
        actionUrl: '',
        itemName: '',
        warningText: @js($warning),
    }"
    x-on:open-confirm-delete.window="
        if ($event.detail && $event.detail.modal === '{{ $name }}') {
            actionUrl = $event.detail.action || '';
            itemName = $event.detail.name || '';
            if ($event.detail.warning) {
                warningText = $event.detail.warning;
            }
            $dispatch('open-modal', '{{ $name }}');
        }
    "
>
    <x-modal :name="$name" maxWidth="md" focusable :labelledBy="$name.'-title'">
        <div class="p-6 space-y-5 bg-paper">
            <div class="flex items-start gap-3.5">
                <span class="inline-flex items-center justify-center w-10 h-10 shrink-0 rounded-control border border-fail bg-fail-bg text-fail" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </span>
                <div class="min-w-0 space-y-1">
                    <h2 id="{{ $name }}-title" class="text-lg font-semibold text-ink tracking-tight">
                        {{ $title }}
                    </h2>
                    <p class="text-sm text-mid-gray leading-relaxed" x-text="warningText"></p>
                </div>
            </div>

            <div class="bg-surface-alt border border-hairline rounded-control px-3.5 py-2.5 space-y-1">
                <p class="text-xs font-medium uppercase tracking-wider text-mid-gray">Data yang akan dihapus</p>
                <p class="text-sm font-semibold text-ink break-all" x-text="itemName"></p>
            </div>

            <form method="POST"
                  :action="actionUrl"
                  class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-4 border-t border-hairline">
                @csrf
                @method('DELETE')

                <x-secondary-button type="button"
                                    x-on:click="$dispatch('close')"
                                    class="min-h-[44px] w-full sm:w-auto">
                    {{ $cancelLabel }}
                </x-secondary-button>

                <x-danger-button type="submit"
                                 class="min-h-[44px] w-full sm:w-auto">
                    {{ $confirmLabel }}
                </x-danger-button>
            </form>
        </div>
    </x-modal>
</div>
