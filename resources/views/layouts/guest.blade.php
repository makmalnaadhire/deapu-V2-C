<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk — DEAPU</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased bg-slate-100">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-blue-800 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
            Langsung ke konten utama
        </a>

        <main id="konten-utama" class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4">
            <div class="text-center mb-4">
                <a href="{{ route('beranda') }}" class="text-2xl font-bold text-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 rounded-md px-2 py-1">
                    DEAPU
                </a>
                <p class="mt-1 text-sm text-slate-700">
                    Dasbor Evaluasi Aksesibilitas, Performa, dan Usability
                </p>
            </div>

            <div class="w-full sm:max-w-md px-6 py-6 bg-white border border-slate-200 shadow-sm rounded-lg">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
