<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk | DEAPU</title>


        @include('partials.kurangi-gerak-head')

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-ink antialiased bg-canvas min-h-screen flex flex-col">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-control focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-paper focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2">
            Langsung ke konten utama
        </a>

        <header class="flex justify-end px-4 pt-4">
            <x-saklar-gerak />
        </header>

        <main id="konten-utama" class="flex-1 flex flex-col sm:justify-center items-center pt-6 sm:pt-0 pb-10 px-4" tabindex="-1">
            <div class="text-center mb-6">
                <a href="{{ route('beranda') }}" class="text-2xl font-semibold tracking-tight text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 rounded-control px-2 py-1">
                    DEAPU
                </a>
                <p class="mt-1.5 text-sm text-mid-gray">
                    Dasbor Evaluasi Aksesibilitas, Performa, dan Usability
                </p>
            </div>

            <div class="w-full sm:max-w-md px-6 py-6 bg-paper border border-hairline rounded-card">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>