@props([
    'id',
    'title',
    'subtitle' => null,
    'heightClass' => 'h-80',
])

<section aria-labelledby="judul-{{ $id }}"
         x-data="{ showTable: false }"
         class="bg-paper border border-hairline rounded-card p-5 sm:p-6 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div>
            <h2 id="judul-{{ $id }}" class="text-lg font-semibold text-ink tracking-tight">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-1 max-w-3xl text-sm text-mid-gray">{{ $subtitle }}</p>
            @endif
        </div>
        <button type="button"
                @click="showTable = !showTable"
                :aria-expanded="showTable.toString()"
                aria-controls="tabel-{{ $id }}"
                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 self-start shrink-0 px-3 rounded-control border border-hairline bg-paper text-xs font-medium text-ink hover:bg-canvas transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
            <svg class="w-4 h-4 text-mid-gray shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125M13.125 12h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125M20.625 12c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5M12 14.625v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 14.625c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m0 1.5v-1.5m0 0c0-.621.504-1.125 1.125-1.125m0 0h7.5" />
            </svg>
            <span x-text="showTable ? 'Sembunyikan Tabel Data' : 'Tampilkan Tabel Data Alternatif'">Tampilkan Tabel Data Alternatif</span>
        </button>
    </div>

    <div class="relative w-full {{ $heightClass }}">
        <canvas id="{{ $id }}" role="img" aria-label="{{ $title }}"></canvas>
    </div>

    <div id="tabel-{{ $id }}"
         x-show="showTable"
         x-cloak
         tabindex="0"
         role="region"
         aria-label="Tabel data {{ $title }}"
         class="overflow-x-auto bg-paper border border-hairline rounded-card focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
        {{ $slot }}
    </div>
</section>
