<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>DEAPU — Dasbor Evaluasi Aksesibilitas, Performa, dan Usability</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-100 text-slate-900">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-blue-800 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
            Langsung ke konten utama
        </a>

        <main id="konten-utama" class="min-h-screen flex items-center justify-center px-4 py-12">
            <div class="max-w-2xl w-full bg-white border border-slate-200 rounded-xl shadow-sm p-8">
                <p class="text-sm font-semibold uppercase tracking-wider text-blue-800">
                    Kawasan Penyangga IKN
                </p>
                <h1 class="mt-2 text-3xl font-bold text-slate-900">
                    DEAPU — Dasbor Evaluasi Aksesibilitas, Performa, dan Usability
                </h1>
                <p class="mt-4 text-base text-slate-700 leading-relaxed">
                    Sistem evaluasi terpadu portal layanan publik Kabupaten Penajam Paser Utara, Kabupaten Kutai Kartanegara, Kota Balikpapan, dan Kota Samarinda berdasarkan standar WCAG 2.1 AA, metrik performa Lighthouse, serta survei usability SUS dan Heuristik Nielsen.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center px-5 py-2.5 rounded-md bg-blue-800 text-white text-sm font-semibold hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                            Buka Dasbor
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center px-5 py-2.5 rounded-md bg-blue-800 text-white text-sm font-semibold hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                            Masuk ke Sistem
                        </a>
                    @endauth
                </div>
            </div>
        </main>
    </body>
</html>
