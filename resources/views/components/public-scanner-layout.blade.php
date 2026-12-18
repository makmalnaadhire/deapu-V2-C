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

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-canvas text-ink min-h-screen flex flex-col">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-control focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-paper focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2">
            Langsung ke konten utama
        </a>

        <header class="bg-paper border-b border-hairline">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-baseline gap-3 min-w-0">
                    <a href="{{ route('beranda') }}"
                       class="text-lg font-semibold tracking-tight text-ink rounded-control px-1.5 py-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                        DEAPU
                    </a>
                    <span class="text-xs text-mid-gray truncate">
                        Instrumen Pindai Publik Portal Layanan
                    </span>
                </div>

                <nav aria-label="Navigasi pemindai publik" class="flex flex-wrap items-center gap-2">
                    <x-saklar-gerak />
                    <a href="{{ route('cek.index') }}"
                       @if (request()->routeIs('cek.index')) aria-current="page" @endif
                       class="min-h-[44px] inline-flex items-center gap-2 px-3.5 py-2 rounded-control text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 {{ request()->routeIs('cek.index') ? 'bg-canvas text-ink border border-hairline' : 'bg-paper text-ink border border-hairline hover:bg-canvas' }}">
                        <span>Pindai URL</span>
                    </a>

                    @auth
                        @if (Auth::user()->isPeneliti())
                            <a href="{{ route('dashboard') }}"
                               class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-control bg-ink text-paper hover:bg-ink-soft text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                <span>Kembali ke Dasbor Utama</span>
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}"
                               class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-control bg-ink text-paper hover:bg-ink-soft text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                <span>Buka Dasbor</span>
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}"
                           class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-control bg-ink text-paper hover:bg-ink-soft text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            <span>Masuk Akun</span>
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
