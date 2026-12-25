<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>DEAPU: Dasbor Evaluasi Aksesibilitas, Performa, dan Usability</title>

        @include('partials.kurangi-gerak-head')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php
        $fokus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2';
        $fokusGelap = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-paper focus-visible:ring-offset-2 focus-visible:ring-offset-nav';
        $tombolPrimer = "inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-control bg-brand px-5 text-sm font-medium text-paper hover:bg-brand-strong {$fokus}";
        $tombolTerang = "inline-flex min-h-[44px] items-center justify-center rounded-control bg-paper px-4 text-sm font-medium text-brand hover:bg-brand-soft {$fokusGelap}";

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
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-control focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-paper focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
            Langsung ke konten utama
        </a>

        <header class="bg-nav text-paper">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center gap-x-3 gap-y-1 py-3">
                <p class="flex-1 text-lg font-semibold tracking-tight">DEAPU</p>

                <x-saklar-gerak varian="gelap" />

                <nav aria-label="Navigasi utama" class="flex w-full items-center justify-end gap-1 sm:w-auto sm:gap-2">
                    <a href="{{ route('cek.index') }}"
                       class="inline-flex min-h-[44px] items-center rounded-control px-3 text-sm font-medium text-nav-ink hover:bg-nav-active hover:text-paper {{ $fokusGelap }}">
                        Pindai URL
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="{{ $tombolTerang }}">Buka Dasbor</a>
                    @else
                        <a href="{{ route('login') }}" class="{{ $tombolTerang }}">Masuk</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main id="konten-utama" tabindex="-1" class="focus:outline-none">
            <section aria-labelledby="judul-beranda" class="bg-nav text-paper">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-14 lg:pt-16 lg:pb-24 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                    <div class="lg:col-span-6">
                        <h1 id="judul-beranda" class="text-3xl sm:text-4xl lg:text-5xl font-semibold tracking-tight leading-[1.12] text-balance">
                            Seberapa siap portal pemerintah melayani semua warga?
                        </h1>
                        <p class="mt-5 max-w-xl text-base sm:text-lg text-nav-ink leading-relaxed">
                            DEAPU, Dasbor Evaluasi Aksesibilitas, Performa, dan Usability, menilai situs layanan publik di kawasan penyangga IKN lalu mengurutkan mana yang paling mendesak diperbaiki.
                        </p>
                    </div>

                    {{-- Formulir GET biasa: tetap jalan tanpa JavaScript, alamatnya dibawa ke halaman pindai. --}}
                    <form method="GET" action="{{ route('cek.index') }}" class="lg:col-span-6 bg-paper text-ink rounded-card p-5 sm:p-7">
                        <h2 class="text-lg font-semibold tracking-tight">Pindai satu halaman sekarang</h2>
                        <p class="mt-1 text-sm text-mid-gray">Gratis dan tanpa akun. Hasilnya muncul dalam 15 sampai 40 detik.</p>

                        <label for="url-beranda" class="mt-5 block text-sm font-medium">Alamat halaman</label>
                        <div class="mt-1.5 flex flex-col sm:flex-row gap-3">
                            <input id="url-beranda"
                                   name="url"
                                   type="url"
                                   required
                                   autocomplete="url"
                                   placeholder="https://balikpapan.go.id"
                                   class="block w-full min-w-0 flex-1 rounded-control border border-control bg-paper px-3.5 text-sm text-ink placeholder:text-mid-gray focus:border-brand focus:ring-1 focus:ring-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            <button type="submit" class="{{ $tombolPrimer }}">Pindai URL</button>
                        </div>

                        <div class="mt-6 border-t border-hairline pt-5">
                            <p class="text-sm font-medium">Cara membaca skornya</p>
                            <x-mistar-skor ambang class="mt-3" />
                            <dl class="mt-2 grid grid-cols-3 gap-2 text-xs">
                                <div>
                                    <dt class="font-semibold text-fail">Kritis</dt>
                                    <dd class="text-mid-gray tabular-nums">0 sampai 49</dd>
                                </div>
                                <div class="text-center">
                                    <dt class="font-semibold text-warning">Perlu Perbaikan</dt>
                                    <dd class="text-mid-gray tabular-nums">50 sampai 89</dd>
                                </div>
                                <div class="text-right">
                                    <dt class="font-semibold text-pass">Baik</dt>
                                    <dd class="text-mid-gray tabular-nums">90 sampai 100</dd>
                                </div>
                            </dl>
                        </div>
                    </form>
                </div>
            </section>

            <section aria-labelledby="judul-dimensi" class="bg-paper">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
                    <h2 id="judul-dimensi" class="text-2xl sm:text-3xl font-semibold tracking-tight text-ink">Apa yang Dinilai</h2>
                    <p class="mt-3 max-w-2xl text-base text-mid-gray leading-relaxed">Tiga dimensi diukur dengan alat yang berbeda, lalu digabung menjadi satu indeks prioritas perbaikan.</p>

                    <div class="mt-8 border-t border-hairline">
                        @foreach ($dimensi as $item)
                            <article class="grid grid-cols-1 md:grid-cols-12 gap-x-8 gap-y-3 border-b border-hairline py-6">
                                <h3 class="md:col-span-3 text-lg font-semibold tracking-tight text-ink">{{ $item['judul'] }}</h3>
                                <p class="md:col-span-5 text-base text-ink leading-relaxed">{{ $item['diukur'] }}</p>
                                <p class="md:col-span-4 text-sm text-mid-gray leading-relaxed"><span class="font-medium text-ink">Sumber data:</span> {{ $item['sumber'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <section aria-labelledby="judul-wilayah" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <div class="lg:col-span-4">
                        <h2 id="judul-wilayah" class="text-2xl sm:text-3xl font-semibold tracking-tight text-ink">Wilayah Cakupan</h2>
                        <p class="mt-3 text-base text-mid-gray leading-relaxed">Empat daerah penyangga Ibu Kota Nusantara.</p>
                    </div>

                    <ul class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($wilayah as $nama)
                            <li class="rounded-card border border-hairline bg-paper px-5 py-4 text-base font-medium text-ink">{{ $nama }}</li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </main>

        <footer class="bg-paper border-t border-hairline">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-2 text-sm text-mid-gray leading-relaxed">
                <p>Skripsi S1 Sistem Informasi, Universitas Mulia Balikpapan. Muhammad Akmal Naadhir Efriandi (2413045).</p>
                <p>Dirancang mengacu pada WCAG 2.1 Level AA.</p>
            </div>
        </footer>
    </body>
</html>
