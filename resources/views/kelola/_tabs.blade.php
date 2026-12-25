<nav aria-label="Submenu kelola data master" class="bg-paper border border-hairline rounded-card p-2 flex flex-wrap gap-2">
    <a href="{{ route('kelola.wilayah.index') }}"
       @if(request()->routeIs('kelola.wilayah.*')) aria-current="page" @endif
       class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-control text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ request()->routeIs('kelola.wilayah.*') ? 'bg-brand text-paper' : 'text-ink hover:bg-canvas' }}">
        Wilayah
    </a>
    <a href="{{ route('kelola.instansi.index') }}"
       @if(request()->routeIs('kelola.instansi.*')) aria-current="page" @endif
       class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-control text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ request()->routeIs('kelola.instansi.*') ? 'bg-brand text-paper' : 'text-ink hover:bg-canvas' }}">
        Instansi
    </a>
    <a href="{{ route('kelola.situs.index') }}"
       @if(request()->routeIs('kelola.situs.*')) aria-current="page" @endif
       class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-control text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ request()->routeIs('kelola.situs.*') ? 'bg-brand text-paper' : 'text-ink hover:bg-canvas' }}">
        Situs
    </a>
    <a href="{{ route('kelola.halaman.index') }}"
       @if(request()->routeIs('kelola.halaman.*')) aria-current="page" @endif
       class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-control text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ request()->routeIs('kelola.halaman.*') ? 'bg-brand text-paper' : 'text-ink hover:bg-canvas' }}">
        Halaman
    </a>
</nav>
