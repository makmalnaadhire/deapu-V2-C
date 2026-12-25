<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>DEAPU: Dasbor Evaluasi Aksesibilitas, Performa, dan Usability</title>

        @include('partials.kurangi-gerak-head')

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php
        $fokus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2';
        $tombolPrimer = "inline-flex min-h-[44px] items-center justify-center rounded-control bg-ink px-5 py-2.5 text-sm font-medium text-paper transition hover:bg-ink-soft active:bg-ink {$fokus}";
        // Batas tombol sekunder memakai ink, bukan hairline, agar bentuk tombol tetap terlihat jelas di atas canvas.
        $tombolSekunder = "inline-flex min-h-[44px] items-center justify-center rounded-control border border-ink bg-paper px-5 py-2.5 text-sm font-medium text-ink transition hover:bg-surface-alt active:bg-canvas {$fokus}";

        $dimensi = [
            [
                'judul' => 'Aksesibilitas',
                'diukur' => 'Kesesuaian halaman dengan kriteria WCAG 2.1, agar dapat dipakai semua orang, termasuk pengguna pembaca layar.',
                'sumber' => 'aXe, WAVE, dan IBM Equal Access',
            ],
            [
                'judul' => 'Performa',
                'diukur' => 'Kecepatan halaman terbuka dan siap dipakai.',
                'sumber' => 'Google Lighthouse pada perangkat seluler dan komputer',
            ],
            [
                'judul' => 'Usability',
                'diukur' => 'Kemudahan warga menyelesaikan urusan layanan di situs tersebut.',
                'sumber' => 'Survei 10 butir SUS dan 18 butir Heuristik Nielsen',
            ],
        ];

        $wilayah = [
            'Kab. Penajam Paser Utara',
            'Kab. Kutai Kartanegara',
            'Kota Balikpapan',
            'Kota Samarinda',
        ];
    @endphp
    <body class="font-sans antialiased bg-canvas text-ink">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-control focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-paper focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2">
            Langsung ke konten utama
        </a>

        <header class="bg-paper border-b border-hairline">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center gap-x-3 gap-y-1 py-2">
                <p class="flex-1 text-base font-semibold tracking-tight text-ink">DEAPU</p>

                <x-saklar-gerak />

                <nav aria-label="Navigasi utama" class="flex w-full items-center justify-end gap-1 sm:w-auto sm:gap-2">
                    <a href="{{ route('cek.index') }}"
                       class="inline-flex min-h-[44px] items-center rounded-control px-3 text-sm font-medium text-ink underline-offset-4 hover:underline active:bg-canvas {{ $fokus }}">
                        Pindai URL
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="{{ str_replace('px-5', 'px-4', $tombolPrimer) }}">Buka Dasbor</a>
                    @else
                        <a href="{{ route('login') }}" class="{{ str_replace('px-5', 'px-4', $tombolPrimer) }}">Masuk</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main id="konten-utama" tabindex="-1" class="focus:outline-none">
            <section aria-labelledby="judul-beranda" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-14 sm:pt-20 sm:pb-20">
                <p class="text-xs font-medium uppercase tracking-wider text-mid-gray">Kawasan Penyangga IKN</p>
                <h1 id="judul-beranda" class="mt-3 max-w-3xl text-3xl sm:text-4xl font-semibold tracking-tight text-ink leading-tight">
                    DEAPU: Dasbor Evaluasi Aksesibilitas, Performa, dan Usability
                </h1>
                <p class="mt-5 max-w-2xl text-base sm:text-lg text-mid-gray leading-relaxed">
                    DEAPU menilai situs layanan publik pemerintah daerah: apakah bisa dipakai semua orang, cepat terbuka, dan mudah digunakan warga.
                </p>

                <div class="mt-8 flex flex-col sm:flex-row sm:flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="{{ $tombolPrimer }}">Buka Dasbor</a>
                    @else
                        <a href="{{ route('login') }}" class="{{ $tombolPrimer }}">Masuk ke Sistem</a>
                    @endauth
                    <a href="{{ route('cek.index') }}" class="{{ $tombolSekunder }}">Pindai Situs Tanpa Login</a>
                </div>
            </section>

            <section aria-labelledby="judul-dimensi" class="bg-paper border-y border-hairline">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                    <h2 id="judul-dimensi" class="text-xl sm:text-2xl font-semibold tracking-tight text-ink">Apa yang Dinilai</h2>

                    <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-8 md:gap-10">
                        @foreach ($dimensi as $item)
                            <article class="border-t-2 border-ink pt-5">
                                <h3 class="text-lg font-semibold tracking-tight text-ink">{{ $item['judul'] }}</h3>
                                <dl class="mt-4 space-y-4 text-sm leading-relaxed">
                                    <div>
                                        <dt class="text-xs font-medium uppercase tracking-wider text-mid-gray">Yang diukur</dt>
                                        <dd class="mt-1 text-ink">{{ $item['diukur'] }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs font-medium uppercase tracking-wider text-mid-gray">Sumber data</dt>
                                        <dd class="mt-1 text-ink">{{ $item['sumber'] }}</dd>
                                    </div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <section aria-labelledby="judul-wilayah" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-10">
                    <h2 id="judul-wilayah" class="text-xl sm:text-2xl font-semibold tracking-tight text-ink">Wilayah Cakupan</h2>

                    <ul class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-x-10 border-t border-hairline">
                        @foreach ($wilayah as $nama)
                            <li class="border-b border-hairline py-4 text-base font-medium text-ink">{{ $nama }}</li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </main>

        <footer class="bg-paper border-t border-hairline">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-2 text-sm text-mid-gray leading-relaxed">
                <p>Prototipe beta. Skripsi S1 Sistem Informasi, Universitas Mulia Balikpapan. Muhammad Akmal Naadhir Efriandi (2413045).</p>
                <p>Dirancang mengacu pada WCAG 2.1 Level AA.</p>
            </div>
        </footer>
    </body>
</html>
