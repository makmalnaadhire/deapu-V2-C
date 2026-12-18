@php
    $user = Auth::user();
    $isPeneliti = $user->isPeneliti();
@endphp

<!-- Bar Atas Ringkas Khusus Mobile (< lg) -->
<div class="lg:hidden sticky top-0 z-30 shrink-0 bg-paper border-b border-hairline">
    <div class="flex items-center justify-between h-14 px-4">
        <div class="flex items-center gap-3 min-w-0">
            <button type="button"
                    x-ref="sidebarToggle"
                    @click="sidebarOpen ? closeSidebar() : openSidebar()"
                    :aria-expanded="sidebarOpen.toString()"
                    aria-controls="sidebar-navigasi"
                    aria-label="Buka menu navigasi"
                    class="inline-flex items-center justify-center p-2 -ms-2 rounded-control text-ink hover:bg-canvas transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            <a href="{{ route('dashboard') }}"
               class="inline-flex items-baseline gap-2 rounded-control px-1 py-0.5 text-ink hover:text-ink-soft transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                <span class="text-base font-semibold tracking-tight">DEAPU</span>
                <span class="hidden sm:inline text-xs text-mid-gray truncate">Evaluasi Portal IKN</span>
            </a>
        </div>

        <span class="inline-flex items-center rounded-control px-2 py-0.5 text-xs font-medium {{ $isPeneliti ? 'bg-ink text-paper' : 'bg-canvas text-ink border border-hairline' }}">
            {{ $isPeneliti ? 'Peneliti' : 'Pengelola' }}
        </span>
    </div>
</div>

<!-- Backdrop Drawer Mobile -->
<div x-cloak
     x-show="sidebarOpen"
     x-transition:enter="transition-opacity ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @click="closeSidebar()"
     aria-hidden="true"
     class="lg:hidden fixed inset-0 z-40 bg-ink/40">
</div>

<!-- Sidebar Kiri Tetap (Desktop) / Off-Canvas Drawer (Mobile) -->
<aside id="sidebar-navigasi"
       aria-label="Sidebar navigasi DEAPU"
       :inert="sidebarHidden"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 w-64 h-full flex flex-col bg-surface-alt border-r border-hairline transform transition-transform duration-200 ease-out -translate-x-full lg:translate-x-0">
    <!-- Header Sidebar -->
    <div class="shrink-0 flex items-center justify-between gap-2 px-4 py-4 border-b border-hairline">
        <a href="{{ route('dashboard') }}"
           class="min-w-0 rounded-control px-1 py-0.5 block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
            <span class="block text-base font-semibold tracking-tight text-ink leading-tight">DEAPU</span>
            <span class="block mt-0.5 text-xs font-normal text-mid-gray truncate">Evaluasi Portal IKN</span>
        </a>

        <button type="button"
                x-ref="sidebarClose"
                @click="closeSidebar()"
                aria-label="Tutup menu navigasi"
                class="lg:hidden inline-flex items-center justify-center p-1.5 rounded-control text-mid-gray hover:text-ink hover:bg-canvas transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Daftar Menu Navigasi -->
    <nav aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
        <!-- Grup 1: Evaluasi (Semua Peran) -->
        <div role="group" aria-labelledby="nav-grup-evaluasi" class="space-y-1">
            <p id="nav-grup-evaluasi" class="px-2.5 pb-1 text-xs font-medium uppercase tracking-wider text-mid-gray">
                Evaluasi
            </p>

            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                </svg>
                <span>Dasbor</span>
            </x-nav-link>

            <x-nav-link :href="route('prioritas.index')" :active="request()->routeIs('prioritas.*') || request()->routeIs('situs.*')">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
                <span>Peringkat</span>
            </x-nav-link>

            <x-nav-link :href="route('simulasi.index')" :active="request()->routeIs('simulasi.*')">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                </svg>
                <span>Simulasi</span>
            </x-nav-link>

            <x-nav-link :href="route('laporan.index')" :active="request()->routeIs('laporan.*')">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                <span>Laporan</span>
            </x-nav-link>

            <x-nav-link :href="route('metodologi.index')" :active="request()->routeIs('metodologi.*')">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                </svg>
                <span>Metodologi</span>
            </x-nav-link>
        </div>

        <!-- Grup 2: Manajemen (Khusus Peneliti) -->
        @if ($isPeneliti)
            <div role="group" aria-labelledby="nav-grup-manajemen" class="space-y-1">
                <p id="nav-grup-manajemen" class="px-2.5 pb-1 text-xs font-medium uppercase tracking-wider text-mid-gray">
                    Manajemen
                </p>

                <x-nav-link :href="route('kelola.situs.index')" :active="request()->routeIs('kelola.*')">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
                    </svg>
                    <span>Kelola Data</span>
                </x-nav-link>

                <x-nav-link :href="route('impor.show', ['jenis' => 'audit'])" :active="request()->routeIs('impor.*')">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    <span>Impor</span>
                </x-nav-link>

                <x-nav-link :href="route('verifikasi.index')" :active="request()->routeIs('verifikasi.*')">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0118 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375m-8.25-3l1.5 1.5 3-3.75" />
                    </svg>
                    <span>Verifikasi</span>
                </x-nav-link>

                <x-nav-link :href="route('statistik.index')" :active="request()->routeIs('statistik.*')">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5m.75-9l3-3 2.148 2.148A12.061 12.061 0 0116.5 7.605" />
                    </svg>
                    <span>Statistik</span>
                </x-nav-link>

                <x-nav-link :href="route('snapshot.index')" :active="request()->routeIs('snapshot.*')">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                    </svg>
                    <span>Snapshot</span>
                </x-nav-link>

                <x-nav-link :href="route('pengguna.index')" :active="request()->routeIs('pengguna.*')">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    <span>Pengguna</span>
                </x-nav-link>
            </div>
        @endif
    </nav>

    <!-- Footer Sidebar: Pemicu Akun & Menu Dropup -->
    <div class="shrink-0 border-t border-hairline p-2.5">
        <div x-data="{ accountOpen: false }"
             @click.outside="accountOpen = false"
             @keydown.escape.window="if (accountOpen) { accountOpen = false; $refs.accountTrigger.focus(); }"
             class="relative">
            <div id="menu-akun-sidebar"
                 x-cloak
                 x-show="accountOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                 aria-label="Menu akun pengguna"
                 class="absolute bottom-full left-0 right-0 mb-2 z-30 origin-bottom bg-paper border border-hairline rounded-card shadow-sm p-1.5">
                <div class="px-2.5 py-2 border-b border-hairline mb-1">
                    <p class="text-sm font-medium text-ink truncate">{{ $user->name }}</p>
                    <p class="text-xs text-mid-gray truncate">{{ $user->email }}</p>
                    <span class="mt-1.5 inline-flex items-center bg-ink text-paper rounded-control text-xs font-medium px-2 py-0.5">
                        {{ $isPeneliti ? 'Peneliti' : 'Pengelola' }}
                    </span>
                </div>

                <div role="group" aria-labelledby="judul-aksesibilitas-menu" class="border-b border-hairline mb-1 pb-1">
                    <p id="judul-aksesibilitas-menu" class="px-2.5 pt-1 pb-0.5 text-xs font-medium uppercase tracking-wider text-mid-gray">Aksesibilitas</p>
                    <x-saklar-gerak varian="menu" class="w-full" />
                </div>

                <a href="{{ route('profile.edit') }}"
                   @if (request()->routeIs('profile.*')) aria-current="page" @endif
                   class="flex items-center gap-2.5 px-2.5 py-2 text-sm rounded-control transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 {{ request()->routeIs('profile.*') ? 'bg-canvas text-ink font-medium' : 'text-ink hover:bg-canvas' }}">
                    <svg class="w-4 h-4 shrink-0 text-mid-gray" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Profil Saya</span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center gap-2.5 px-2.5 py-2 text-sm text-ink hover:bg-fail-bg hover:text-fail rounded-control transition text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>

            <button type="button"
                    x-ref="accountTrigger"
                    @click="accountOpen = ! accountOpen"
                    :aria-expanded="accountOpen.toString()"
                    aria-controls="menu-akun-sidebar"
                    class="w-full flex items-center justify-between gap-2 p-2 rounded-control hover:bg-canvas transition text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-ink truncate">{{ $user->name }}</p>
                    <p class="text-xs text-mid-gray truncate">{{ $user->email }}</p>
                </div>
                <svg class="w-4 h-4 text-mid-gray shrink-0 transition-transform duration-200"
                     :class="{ 'rotate-180': accountOpen }"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" />
                </svg>
            </button>
        </div>
    </div>
</aside>
