@props(['varian' => 'tombol'])

{{-- Saklar "Kurangi animasi" (WCAG 2.3.3). Status awal dibaca dari kelas <html> yang dipasang skrip di <head>.
     varian "tombol": berbingkai, di atas latar terang; "gelap": di header petrol; "menu": baris di menu akun. --}}
<div x-data="deapuSaklarGerak" {{ $attributes->merge(['class' => 'shrink-0']) }}>
    <button type="button"
            role="switch"
            aria-checked="false"
            :aria-checked="aktif ? 'true' : 'false'"
            @click="ubah()"
            class="{{ match ($varian) {
                'menu' => 'flex w-full min-h-[44px] items-center justify-between gap-2.5 rounded-control px-2.5 text-sm text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2',
                'gelap' => 'inline-flex min-h-[44px] items-center gap-2.5 rounded-control px-3 text-sm font-medium text-nav-ink hover:bg-nav-active hover:text-paper focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-paper focus-visible:ring-offset-2 focus-visible:ring-offset-nav',
                default => 'inline-flex min-h-[44px] items-center gap-2.5 rounded-control border border-hairline bg-paper px-3 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2',
            } }}">
        <span>Kurangi animasi</span>
        <span aria-hidden="true"
              class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full border transition-colors duration-150"
              :class="aktif ? 'border-control bg-brand' : 'border-control bg-paper'">
            <span class="absolute left-[2px] h-3.5 w-3.5 rounded-full transition-transform duration-150"
                  :class="aktif ? 'translate-x-4 bg-paper' : 'translate-x-0 bg-control'"></span>
        </span>
    </button>
    <span role="status" class="sr-only" x-text="pengumuman"></span>
</div>
