<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>DEAPU — Dasbor Evaluasi Aksesibilitas, Performa, dan Usability</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-canvas text-ink">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-control focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-paper focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2">
            Langsung ke konten utama
        </a>

        <main id="konten-utama" class="min-h-screen flex items-center justify-center px-4 py-12" tabindex="-1">
            <div class="max-w-2xl w-full bg-paper border border-hairline rounded-card p-6 sm:p-8">
                <p class="text-xs font-medium uppercase tracking-wider text-mid-gray">
                    Kawasan Penyangga IKN
                </p>
                <h1 class="mt-2 text-2xl sm:text-3xl font-semibold tracking-tight text-ink">
                    DEAPU — Dasbor Evaluasi Aksesibilitas, Performa, dan Usability
                </h1>
                <p class="mt-4 text-sm sm:text-base text-mid-gray leading-relaxed">
                    Sistem evaluasi terpadu portal layanan publik Kabupaten Penajam Paser Utara, Kabupaten Kutai Kartanegara, Kota Balikpapan, dan Kota Samarinda berdasarkan standar WCAG 2.1 AA, metrik performa Lighthouse, serta survei usability SUS dan Heuristik Nielsen.
                </p>

                <div class="mt-8 pt-6 border-t border-hairline flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-wrap gap-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-control bg-ink text-paper text-sm font-medium hover:bg-ink-soft transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                <span>Buka Dasbor</span>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-control bg-ink text-paper text-sm font-medium hover:bg-ink-soft transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                <span>Masuk ke Sistem</span>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                        @endauth
                    </div>
                    <span class="text-xs font-medium text-mid-gray">
                        Standar WCAG 2.1 Level AA
                    </span>
                </div>
            </div>
        </main>
    </body>
</html>
