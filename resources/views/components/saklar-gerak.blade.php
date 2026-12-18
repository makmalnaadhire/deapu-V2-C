@props(['varian' => 'tombol'])

{{-- Saklar "Kurangi animasi" (WCAG 2.3.3). Status awal dibaca dari kelas <html> yang dipasang skrip di <head>.
     varian "tombol": tombol berbingkai untuk header publik; varian "menu": baris di menu akun. --}}
<div x-data="deapuSaklarGerak" {{ $attributes->merge(['class' => 'shrink-0']) }}>
    <button type="button"
            role="switch"
            aria-checked="false"
            :aria-checked="aktif ? 'true' : 'false'"
            @click="ubah()"
            class="{{ $varian === 'menu'
                ? 'flex w-full min-h-[44px] items-center justify-between gap-2.5 rounded-control px-2.5 text-sm text-ink hover:bg-canvas'
                : 'inline-flex min-h-[44px] items-center gap-2.5 rounded-control border border-hairline bg-paper px-3 text-sm font-medium text-ink hover:bg-canvas' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
        <span>Kurangi animasi</span>
        <span aria-hidden="true"
              class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-control border"
              :class="aktif ? 'border-ink bg-ink' : 'border-control bg-paper'">
            <span class="absolute h-3.5 w-3.5 rounded-full"
                  :class="aktif ? 'left-[18px] bg-paper' : 'left-[2px] bg-control'"></span>
        </span>
    </button>
    <span role="status" class="sr-only" x-text="pengumuman"></span>
</div>
