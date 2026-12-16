@props([
    'id',
    'title',
    'subtitle' => null,
    'heightClass' => 'h-80',
])

<section aria-labelledby="judul-{{ $id }}"
         x-data="{ showTable: false }"
         class="bg-white border border-slate-200 rounded-lg shadow-sm p-5 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div>
            <h2 id="judul-{{ $id }}" class="text-base font-bold text-slate-900">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-0.5 text-xs text-slate-700">{{ $subtitle }}</p>
            @endif
        </div>
        <button type="button"
                @click="showTable = !showTable"
                :aria-expanded="showTable.toString()"
                aria-controls="tabel-{{ $id }}"
                class="inline-flex items-center self-start px-3 py-1.5 rounded-md border border-slate-400 bg-white text-xs font-semibold text-slate-800 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
            <span x-text="showTable ? 'Sembunyikan Tabel Data' : 'Tampilkan Tabel Data Alternatif'">Tampilkan Tabel Data Alternatif</span>
        </button>
    </div>

    <div class="relative w-full {{ $heightClass }}">
        <canvas id="{{ $id }}" role="img" aria-label="{{ $title }}"></canvas>
    </div>

    <div id="tabel-{{ $id }}" x-show="showTable" x-cloak class="overflow-x-auto border border-slate-200 rounded-md">
        {{ $slot }}
    </div>
</section>
