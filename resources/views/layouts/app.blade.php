<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' | ' : '' }}DEAPU: Dasbor Evaluasi Aksesibilitas, Performa, dan Usability</title>


        @include('partials.kurangi-gerak-head')

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-canvas text-ink">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-control focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-paper focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2">
            Langsung ke konten utama
        </a>

        <div x-data="deapuShell"
             @keydown.escape.window="closeSidebar()"
             class="min-h-screen flex flex-col bg-canvas">
            @include('layouts.navigation')

            <div class="lg:pl-64 flex-1 flex flex-col bg-canvas" :inert="sidebarOpen && ! isDesktop">
                @isset($header)
                    <header class="bg-paper border-b border-hairline">
                        <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8 flex flex-col-reverse gap-4 xl:flex-row xl:items-start">
                            <div class="min-w-0 flex-1">
                                {{ $header }}
                            </div>
                            <x-saklar-gerak class="self-end xl:self-start" />
                        </div>
                    </header>
                @endisset

                <main id="konten-utama" class="flex-1" tabindex="-1">
                    {{ $slot }}
                </main>

                <footer class="bg-paper border-t border-hairline py-4 mt-10">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-sm text-mid-gray flex flex-col sm:flex-row justify-between gap-2">
                        <span>DEAPU: Evaluasi Portal Layanan Publik Kawasan Penyangga IKN</span>
                        <span>Standar Aksesibilitas WCAG 2.1 Level AA</span>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>
