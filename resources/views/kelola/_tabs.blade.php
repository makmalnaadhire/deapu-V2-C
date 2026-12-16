<nav aria-label="Submenu kelola data master" class="bg-white border border-slate-200 rounded-lg p-2 shadow-sm flex flex-wrap gap-2">
    <a href="{{ route('kelola.wilayah.index') }}"
       @if(request()->routeIs('kelola.wilayah.*')) aria-current="page" @endif
       class="px-3 py-2 rounded-md text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('kelola.wilayah.*') ? 'bg-blue-800 text-white' : 'text-slate-800 hover:bg-slate-100' }}">
        Wilayah
    </a>
    <a href="{{ route('kelola.instansi.index') }}"
       @if(request()->routeIs('kelola.instansi.*')) aria-current="page" @endif
       class="px-3 py-2 rounded-md text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('kelola.instansi.*') ? 'bg-blue-800 text-white' : 'text-slate-800 hover:bg-slate-100' }}">
        Instansi
    </a>
    <a href="{{ route('kelola.situs.index') }}"
       @if(request()->routeIs('kelola.situs.*')) aria-current="page" @endif
       class="px-3 py-2 rounded-md text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('kelola.situs.*') ? 'bg-blue-800 text-white' : 'text-slate-800 hover:bg-slate-100' }}">
        Situs
    </a>
    <a href="{{ route('kelola.halaman.index') }}"
       @if(request()->routeIs('kelola.halaman.*')) aria-current="page" @endif
       class="px-3 py-2 rounded-md text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('kelola.halaman.*') ? 'bg-blue-800 text-white' : 'text-slate-800 hover:bg-slate-100' }}">
        Halaman
    </a>
</nav>
