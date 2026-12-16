<nav x-data="{ open: false }" aria-label="Navigasi utama" class="bg-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-md px-2 py-1 text-lg font-bold text-blue-900 hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                        <span>DEAPU</span>
                    </a>
                </div>

                <div class="hidden space-x-1 xl:ms-5 xl:flex">
                    <a href="{{ route('dashboard') }}"
                       @if(request()->routeIs('dashboard')) aria-current="page" @endif
                       class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        Dasbor
                    </a>

                    <a href="{{ route('prioritas.index') }}"
                       @if(request()->routeIs('prioritas.*') || request()->routeIs('situs.*')) aria-current="page" @endif
                       class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ (request()->routeIs('prioritas.*') || request()->routeIs('situs.*')) ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        Peringkat
                    </a>

                    <a href="{{ route('simulasi.index') }}"
                       @if(request()->routeIs('simulasi.*')) aria-current="page" @endif
                       class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('simulasi.*') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        Simulasi
                    </a>

                    <a href="{{ route('laporan.index') }}"
                       @if(request()->routeIs('laporan.*')) aria-current="page" @endif
                       class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('laporan.*') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        Laporan
                    </a>

                    <a href="{{ route('metodologi.index') }}"
                       @if(request()->routeIs('metodologi.*')) aria-current="page" @endif
                       class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('metodologi.*') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        Metodologi
                    </a>

                    @if(Auth::user()->isPeneliti())
                        <a href="{{ route('kelola.situs.index') }}"
                           @if(request()->routeIs('kelola.*')) aria-current="page" @endif
                           class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('kelola.*') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            Kelola Data
                        </a>

                        <a href="{{ route('impor.show', ['jenis' => 'audit']) }}"
                           @if(request()->routeIs('impor.*')) aria-current="page" @endif
                           class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('impor.*') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            Impor
                        </a>

                        <a href="{{ route('verifikasi.index') }}"
                           @if(request()->routeIs('verifikasi.*')) aria-current="page" @endif
                           class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('verifikasi.*') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            Verifikasi
                        </a>

                        <a href="{{ route('statistik.index') }}"
                           @if(request()->routeIs('statistik.*')) aria-current="page" @endif
                           class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('statistik.*') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            Statistik
                        </a>

                        <a href="{{ route('snapshot.index') }}"
                           @if(request()->routeIs('snapshot.*')) aria-current="page" @endif
                           class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('snapshot.*') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            Snapshot
                        </a>

                        <a href="{{ route('pengguna.index') }}"
                           @if(request()->routeIs('pengguna.*')) aria-current="page" @endif
                           class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ request()->routeIs('pengguna.*') ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            Pengguna
                        </a>
                    @endif
                </div>
            </div>

            <div class="hidden xl:flex xl:items-center xl:ms-3 gap-2">
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ Auth::user()->isPeneliti() ? 'bg-blue-100 text-blue-900' : 'bg-emerald-100 text-emerald-900' }}">
                    {{ Auth::user()->isPeneliti() ? 'Peneliti' : 'Pengelola' }}
                </span>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" class="inline-flex items-center px-3 py-2 border border-slate-300 text-xs font-semibold rounded-md text-slate-800 bg-white hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 transition">
                            <span>{{ Auth::user()->name }}</span>
                            <svg class="ms-1.5 fill-current h-4 w-4 text-slate-700" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profil Saya
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                Keluar
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center xl:hidden">
                <button type="button"
                        @click="open = ! open"
                        :aria-expanded="open.toString()"
                        aria-controls="menu-seluler"
                        aria-label="Buka menu navigasi"
                        class="inline-flex items-center justify-center p-2 rounded-md text-slate-700 hover:text-slate-900 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div id="menu-seluler" :class="{'block': open, 'hidden': ! open}" class="hidden xl:hidden border-t border-slate-200">
        <div class="pt-2 pb-3 space-y-1 px-4">
            <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Dasbor</a>
            <a href="{{ route('prioritas.index') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('prioritas.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Peringkat</a>
            <a href="{{ route('simulasi.index') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('simulasi.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Simulasi</a>
            <a href="{{ route('laporan.index') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('laporan.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Laporan</a>
            <a href="{{ route('metodologi.index') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('metodologi.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Metodologi</a>
            @if(Auth::user()->isPeneliti())
                <a href="{{ route('kelola.situs.index') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('kelola.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Kelola Data</a>
                <a href="{{ route('impor.show', ['jenis' => 'audit']) }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('impor.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Impor Data</a>
                <a href="{{ route('verifikasi.index') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('verifikasi.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Verifikasi</a>
                <a href="{{ route('statistik.index') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('statistik.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Statistik</a>
                <a href="{{ route('snapshot.index') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('snapshot.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Snapshot</a>
                <a href="{{ route('pengguna.index') }}" class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('pengguna.*') ? 'bg-blue-50 text-blue-900' : 'text-slate-700 hover:bg-slate-100' }}">Pengguna</a>
            @endif
        </div>

        <div class="pt-4 pb-3 border-t border-slate-200 px-4">
            <div class="font-medium text-base text-slate-900">{{ Auth::user()->name }}</div>
            <div class="font-medium text-sm text-slate-700">{{ Auth::user()->email }}</div>

            <div class="mt-3 space-y-1">
                <a href="{{ route('profile.edit') }}" class="block px-3 py-2 rounded-md text-base font-medium text-slate-700 hover:bg-slate-100">Profil Saya</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left block px-3 py-2 rounded-md text-base font-medium text-slate-700 hover:bg-slate-100">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</nav>
