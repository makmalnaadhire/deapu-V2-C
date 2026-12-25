<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? 'Survei Usability Portal Layanan Publik | DEAPU' }}</title>

        @include('partials.kurangi-gerak-head')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-canvas text-ink overflow-x-hidden">
        <a href="#konten-survei" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-control focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-paper">
            Langsung ke formulir survei
        </a>

        <header class="bg-nav text-paper py-6 px-3 sm:px-6">
            <div class="max-w-2xl mx-auto">
                <p class="text-sm text-nav-muted">Survei Penelitian Anonim DEAPU</p>
                <h1 class="mt-1 text-lg sm:text-xl font-semibold leading-snug">
                    Evaluasi Usability Portal Layanan Publik
                </h1>
            </div>
        </header>

        <main id="konten-survei" class="max-w-2xl mx-auto px-3 sm:px-6 py-6" tabindex="-1">
            {{ $slot }}
        </main>

        <footer class="max-w-2xl mx-auto px-3 sm:px-6 py-6 text-xs text-mid-gray text-center">
            Survei ini sepenuhnya anonim. Sistem tidak mengumpulkan nama, alamat email, maupun alamat IP Anda.
        </footer>
    </body>
</html>
