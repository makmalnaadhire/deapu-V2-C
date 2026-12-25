<x-app-layout>
    <x-slot name="title">Metodologi</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="font-bold text-xl text-slate-900 leading-tight">Metodologi &amp; Dokumentasi Rumus DEAPU</h1>
            <p class="mt-1 text-sm text-slate-700">
                Referensi resmi rumus perhitungan Indeks Aksesibilitas, Performa, Usability, IPP, normalisasi CSS selector, dan metode klasifikasi Tertil.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Aturan Presisi -->
            <section aria-labelledby="met-presisi" class="bg-blue-50 border border-blue-200 rounded-lg p-5 space-y-2">
                <h2 id="met-presisi" class="text-base font-bold text-blue-950">Aturan Presisi &amp; Pembulatan</h2>
                <p class="text-sm text-slate-900 leading-relaxed">
                    Seluruh perhitungan internal dilakukan dalam presisi penuh (<em>floating-point double</em>). Pembulatan <strong>1 angka di belakang koma</strong> dengan metode <code>HALF_UP</code> dan pemisah koma Bahasa Indonesia (contoh: <code>33,2</code>) hanya diterapkan pada lapisan tampilan antarmuka dan berkas ekspor laporan.
                </p>
            </section>

            <!-- Rumus 2.1 -->
            <section aria-labelledby="rumus-2-1" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 space-y-3">
                <h2 id="rumus-2-1" class="text-lg font-bold text-slate-900">Rumus 2.1: Indeks Aksesibilitas (IA)</h2>
                <p class="text-sm text-slate-800 leading-relaxed">
                    Setiap halaman diuji menggunakan 3 alat otomatis (<strong>axe</strong>, <strong>WAVE</strong>, dan <strong>IBM Equal Access</strong>) lalu dideduplikasi menjadi himpunan gabungan (<em>union set</em>) <code>unique_issues</code> khusus untuk temuan bertipe <code>pelanggaran</code> pada <strong>WCAG 2.1 Level A dan AA</strong>. Temuan berstatus <code>perlu_tinjau</code> (<em>Needs Review</em>) dan Level AAA dicatat dengan <code>is_counted = false</code> serta tidak memengaruhi IA.
                </p>
                <div class="rounded-md bg-slate-100 border border-slate-300 p-4 font-mono text-sm text-slate-900 break-words">
                    IA = ((max &minus; x) / (max &minus; min)) &times; 100
                </div>
                <ul class="list-disc list-inside text-sm text-slate-800 space-y-1">
                    <li><code>x</code> = rata-rata jumlah <code>unique_issues</code> (berasal dari <code>is_counted = true</code>) per halaman aktif situs.</li>
                    <li><code>min</code> dan <code>max</code> dihitung dari seluruh situs berstatus <strong>aktif</strong> pada snapshot yang sama (situs berstatus <strong>gagal dimuat</strong> wajib dikecualikan).</li>
                    <li><em>Edge case:</em> apabila <code>max == min</code>, nilai <code>IA</code> ditetapkan <code>100,0</code> disertai catatan peringatan pada snapshot.</li>
                </ul>
            </section>

            <!-- Rumus 2.2 -->
            <section aria-labelledby="rumus-2-2" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 space-y-3">
                <h2 id="rumus-2-2" class="text-lg font-bold text-slate-900">Rumus 2.2: Indeks Performa (IP)</h2>
                <p class="text-sm text-slate-800 leading-relaxed">
                    Pengujian Google Lighthouse dijalankan 3 kali percobaan per halaman pada perangkat <strong>seluler</strong> dan <strong>komputer</strong>. Untuk setiap halaman dan perangkat dihitung nilai <strong>median</strong> skor percobaan (bila percobaan &lt; 3, peringatan ditampilkan dan median dihitung dari percobaan yang tersedia).
                </p>
                <div class="rounded-md bg-slate-100 border border-slate-300 p-4 font-mono text-sm text-slate-900 break-words">
                    IP = (S_seluler + S_komputer) / 2
                </div>
                <p class="text-sm text-slate-800">
                    <code>S_seluler</code> adalah rata-rata median performa seluler seluruh halaman situs, dan <code>S_komputer</code> adalah rata-rata median performa komputer seluruh halaman situs. Metrik <em>Core Web Vitals</em> (FCP, LCP dengan ambang baik <strong>&le; 2,5 detik</strong>, TBT, CLS) turut ditampilkan pada rincian situs.
                </p>
            </section>

            <!-- Rumus 2.3 -->
            <section aria-labelledby="rumus-2-3" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 space-y-3">
                <h2 id="rumus-2-3" class="text-lg font-bold text-slate-900">Rumus 2.3: Indeks Usability (IU)</h2>
                <p class="text-sm text-slate-800 leading-relaxed">
                    Hanya diterapkan pada kelompok <strong>Portal Utama</strong> (<code>disurvei = true</code>) melalui kuesioner anonim (tanpa nama, email, maupun IP) dengan 28 butir lengkap bernilai bilangan bulat 1–5 (18 butir Heuristik Nielsen dan 10 butir <em>System Usability Scale</em> / SUS). Baris survei tidak lengkap ditandai <code>is_valid = false</code> dan dikecualikan dari kalkulasi.
                </p>
                <div class="rounded-md bg-slate-100 border border-slate-300 p-4 font-mono text-sm text-slate-900 space-y-2 overflow-x-auto">
                    <div>SUS = 2,5 &times; (&Sigma;(b_ganjil &minus; 1) + &Sigma;(5 &minus; b_genap))</div>
                    <div>IU  = (SUS&#772; + ((N&#772; &minus; 1) / 4) &times; 100) / 2</div>
                </div>
                <ul class="list-disc list-inside text-sm text-slate-800 space-y-1">
                    <li><code>SUS&#772;</code> = rata-rata skor SUS seluruh responden valid pada portal tersebut.</li>
                    <li><code>N&#772;</code> = rata-rata seluruh jawaban <code>n1..n18</code> dari responden valid portal tersebut.</li>
                </ul>
            </section>

            <!-- Rumus 2.4 -->
            <section aria-labelledby="rumus-2-4" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 space-y-3">
                <h2 id="rumus-2-4" class="text-lg font-bold text-slate-900">Rumus 2.4: Indeks Prioritas Perbaikan (IPP &amp; IPP Teknis)</h2>
                <p class="text-sm text-slate-800 leading-relaxed">
                    IPP mengukur tingkat urgensi perbaikan berdasarkan jarak skor terhadap nilai ideal 100 (semakin tinggi IPP, semakin mendesak perbaikan). Bobot setara default menggunakan pecahan eksak <code>1/3</code> (bukan <code>0,33</code>).
                </p>
                <div class="rounded-md bg-slate-100 border border-slate-300 p-4 font-mono text-sm text-slate-900 space-y-2 overflow-x-auto">
                    <div>IPP Penuh (Portal Utama, disurvei = true):   IPP = w_a&times;(100 &minus; IA) + w_p&times;(100 &minus; IP) + w_u&times;(100 &minus; IU)</div>
                    <div>IPP Teknis (Perangkat Daerah, disurvei = false): IPP_Teknis = 0,5&times;(100 &minus; IA) + 0,5&times;(100 &minus; IP)</div>
                </div>
            </section>

            <!-- Normalisasi Selector -->
            <section aria-labelledby="met-selector" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 space-y-3">
                <h2 id="met-selector" class="text-lg font-bold text-slate-900">Aturan Normalisasi CSS Selector &amp; Deduplikasi</h2>
                <ol class="list-decimal list-inside text-sm text-slate-800 space-y-1.5">
                    <li>Hilangkan spasi awal/akhir (<code>trim</code>) dan ubah seluruh teks menjadi huruf kecil (<code>lowercase</code>).</li>
                    <li>Rapikan spasi ganda menjadi satu spasi dan seragamkan spasi di sekitar kombinator <code>&gt;</code>, <code>+</code>, dan <code>~</code> (tanpa merusak operator atribut <code>~=</code>).</li>
                    <li>Hapus <em>pseudo-class</em> posisi yang tidak stabil: <code>:nth-child(...)</code>, <code>:nth-of-type(...)</code>, <code>:first-child</code>, dan <code>:last-child</code>.</li>
                    <li>Jaga panjang hasil maksimal 255 karakter (tambahkan hash SHA-256 deterministik bila melebihi batas indeks unik basis data).</li>
                </ol>
                <p class="text-sm text-slate-800">
                    Temuan yang memiliki kombinasi <code>(page_id, kriteria_wcag, selector_norm)</code> yang sama lintas alat digabungkan ke satu entri <code>unique_issues</code> dengan penanda alat pendeteksi masing-masing.
                </p>
            </section>

            <!-- Klasifikasi Tertil -->
            <section aria-labelledby="met-tertil" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6 space-y-3">
                <h2 id="met-tertil" class="text-lg font-bold text-slate-900">Klasifikasi Tingkatan Prioritas (Metode Tertil)</h2>
                <p class="text-sm text-slate-800 leading-relaxed">
                    Daftar peringkat <strong>wajib dipisah</strong> ke dalam dua kelompok independen: <strong>Kelompok A (Portal Utama, IPP Penuh)</strong> dan <strong>Kelompok B (Perangkat Daerah, IPP Teknis)</strong>. Masing-masing kelompok diurutkan menurun berdasarkan IPP, lalu dibagi menjadi 3 tingkatan menggunakan metode Tertil:
                </p>
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-metodologi-index-1">
                    <table class="min-w-full divide-y divide-slate-200 text-sm border border-slate-200">
                        <caption id="tabel-metodologi-index-1" class="sr-only">Aturan klasifikasi Tingkatan Prioritas metode Tertil</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold text-slate-800">Tingkatan</th>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold text-slate-800">Aturan Peringkat (dari n situs)</th>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold text-slate-800">Makna Tindak Lanjut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            <tr>
                                <td class="px-4 py-2.5"><x-badge-tier :tingkatan="1" /></td>
                                <td class="px-4 py-2.5 font-mono text-slate-900">Peringkat 1 s.d. ceil(n / 3)</td>
                                <td class="px-4 py-2.5 text-slate-800">Prioritas utama intervensi segera pada aksesibilitas, performa, dan usability.</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2.5"><x-badge-tier :tingkatan="2" /></td>
                                <td class="px-4 py-2.5 font-mono text-slate-900">Peringkat ceil(n / 3) + 1 s.d. ceil(2n / 3)</td>
                                <td class="px-4 py-2.5 text-slate-800">Perbaikan terjadwal pada siklus pemeliharaan berikutnya.</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2.5"><x-badge-tier :tingkatan="3" /></td>
                                <td class="px-4 py-2.5 font-mono text-slate-900">Sisanya hingga peringkat n</td>
                                <td class="px-4 py-2.5 text-slate-800">Pemeliharaan berkala dan pencegahan regresi mutu layanan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
