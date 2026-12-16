<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' — ' : '' }}DEAPU — Dasbor Evaluasi Aksesibilitas, Performa, dan Usability</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-100 text-slate-900">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-blue-800 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-blue-400">
            Langsung ke konten utama
        </a>

        <div class="min-h-screen flex flex-col">
            @include('layouts.navigation')

            @isset($header)
                <header class="bg-white border-b border-slate-200 shadow-sm">
                    <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main id="konten-utama" class="flex-1" tabindex="-1">
                {{ $slot }}
            </main>

            <footer class="bg-white border-t border-slate-200 py-4 mt-10">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-sm text-slate-700 flex flex-col sm:flex-row justify-between gap-2">
                    <span>DEAPU — Evaluasi Portal Layanan Publik Kawasan Penyangga IKN</span>
                    <span>Standar Aksesibilitas WCAG 2.1 Level AA</span>
                </div>
            </footer>
        </div>
    </body>
</html>
