<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk | DEAPU</title>


        @include('partials.kurangi-gerak-head')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-ink antialiased bg-canvas min-h-screen flex flex-col">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-control focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-paper focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
            Langsung ke konten utama
        </a>

        <header class="bg-nav text-paper">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 py-3">
                <a href="{{ route('beranda') }}" class="-ms-2 inline-flex min-h-[44px] items-center rounded-control px-2 text-lg font-semibold tracking-tight focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-paper focus-visible:ring-offset-2 focus-visible:ring-offset-nav justify-center">
                    DEAPU
                </a>
                <x-saklar-gerak varian="gelap" />
            </div>
        </header>

        <main id="konten-utama" class="flex-1 flex flex-col items-center px-4 pt-10 pb-12 sm:pt-16" tabindex="-1">
            <div class="w-full sm:max-w-md px-6 py-7 sm:px-8 bg-paper border border-hairline rounded-card">
                {{ $slot }}
            </div>
            <p class="mt-6 max-w-md text-center text-sm text-mid-gray">
                Dasbor Evaluasi Aksesibilitas, Performa, dan Usability portal layanan publik kawasan penyangga IKN
            </p>
        </main>
    </body>
</html>