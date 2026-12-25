@props([
    'title' => 'Pindai URL Otomatis | DEAPU',
])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }}</title>


        @include('partials.kurangi-gerak-head')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-canvas text-ink min-h-screen flex flex-col">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-control focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-paper focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
            Langsung ke konten utama
        </a>

        <header class="bg-nav text-paper">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-3">
                <div class="flex flex-1 items-baseline gap-3 min-w-0">
                    <a href="{{ route('beranda') }}"
                       class="text-lg font-semibold tracking-tight text-paper rounded-control px-1.5 py-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-paper focus-visible:ring-offset-2 focus-visible:ring-offset-nav">
                        DEAPU
                    </a>
                    <span class="hidden md:inline text-sm text-nav-muted truncate">
                        Instrumen Pindai Publik Portal Layanan
                    </span>
                </div>

                <x-saklar-gerak varian="gelap" />

                <nav aria-label="Navigasi pemindai publik" class="flex w-full items-center justify-end gap-1 sm:w-auto sm:gap-2">
                    <a href="{{ route('cek.index') }}"
                       @if (request()->routeIs('cek.index')) aria-current="page" @endif
                       class="min-h-[44px] inline-flex items-center gap-2 px-3.5 py-2 rounded-control text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-paper focus-visible:ring-offset-2 focus-visible:ring-offset-nav {{ request()->routeIs('cek.index') ? 'bg-nav-active text-paper' : 'text-nav-ink hover:bg-nav-active hover:text-paper' }}">
                        <span>Pindai URL</span>
                    </a>

                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex min-h-[44px] items-center justify-center gap-2 px-4 rounded-control bg-paper text-brand hover:bg-brand-soft text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-paper focus-visible:ring-offset-2 focus-visible:ring-offset-nav">
                            <span>Buka Dasbor</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex min-h-[44px] items-center justify-center gap-2 px-4 rounded-control bg-paper text-brand hover:bg-brand-soft text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-paper focus-visible:ring-offset-2 focus-visible:ring-offset-nav">
                            <span>Masuk</span>
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main id="konten-utama" class="flex-1 py-6 sm:py-8" tabindex="-1">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                {{ $slot }}
            </div>
        </main>

        <footer class="bg-paper border-t border-hairline py-4 mt-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-xs sm:text-sm text-mid-gray flex flex-col sm:flex-row justify-between gap-2">
                <span>DEAPU: Evaluasi Portal Layanan Publik Kawasan Penyangga IKN</span>
                <span>Data pemindaian bersifat publik per tautan hasil, tanpa penyimpanan alamat IP pengunjung</span>
            </div>
        </footer>
    </body>
</html>
