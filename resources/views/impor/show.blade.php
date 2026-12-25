<x-app-layout>
    <x-slot name="title">{{ $meta['judul'] }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">{{ $meta['judul'] }}</h1>
                <p class="mt-1 text-sm text-mid-gray">{{ $meta['deskripsi'] }}</p>
            </div>
            <a href="{{ route('impor.template', ['jenis' => $jenis]) }}"
               class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-4 bg-paper border border-brand rounded-control font-semibold text-sm text-brand hover:bg-brand-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                Unduh Templat CSV Baku
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <nav aria-label="Pilih jenis impor data" class="bg-paper border border-hairline rounded-card p-2 flex flex-wrap gap-2">
                <a href="{{ route('impor.show', ['jenis' => 'audit']) }}"
                   @if($jenis === 'audit') aria-current="page" @endif
                   class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-control text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ $jenis === 'audit' ? 'bg-brand text-paper' : 'text-ink hover:bg-canvas' }}">
                    Audit Aksesibilitas
                </a>
                <a href="{{ route('impor.show', ['jenis' => 'lighthouse']) }}"
                   @if($jenis === 'lighthouse') aria-current="page" @endif
                   class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-control text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ $jenis === 'lighthouse' ? 'bg-brand text-paper' : 'text-ink hover:bg-canvas' }}">
                    Performa Lighthouse
                </a>
                <a href="{{ route('impor.show', ['jenis' => 'survei']) }}"
                   @if($jenis === 'survei') aria-current="page" @endif
                   class="inline-flex items-center justify-center min-h-[44px] px-3 py-2 rounded-control text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ $jenis === 'survei' ? 'bg-brand text-paper' : 'text-ink hover:bg-canvas' }}">
                    Survei Usability
                </a>
            </nav>

            @if (session('status'))
                <div role="status" class="rounded-card border border-pass bg-pass-bg px-4 py-3 text-sm font-medium text-pass">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('preview_ready'))
                <div role="status" class="rounded-card border border-brand-line bg-brand-soft px-4 py-3 text-sm font-medium text-brand">
                    {{ session('preview_ready') }}
                </div>
            @endif

            @if (session('import_warnings') && count(session('import_warnings')) > 0)
                <div class="rounded-card border border-warning bg-warning-bg px-4 py-3 text-sm text-warning">
                    <p class="font-semibold">Peringatan Impor:</p>
                    <ul class="mt-1 list-disc list-inside space-y-1">
                        @foreach (session('import_warnings') as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-ringkasan-galat fallback="berkas_csv" title="Berkas belum dapat diproses" />

            <section aria-label="Formulir unggah berkas CSV" class="bg-paper border border-hairline rounded-card p-6">
                <h2 class="text-base font-semibold text-ink">Tahap 1: Unggah Berkas CSV untuk Pratinjau</h2>
                <p id="bantuan-berkas-csv" class="mt-1 text-xs text-mid-gray break-words">
                    Header wajib: <code class="font-mono bg-canvas px-1.5 py-0.5 rounded text-ink">{{ implode(',', $meta['header']) }}</code>
                </p>

                <form method="POST" action="{{ route('impor.preview', ['jenis' => $jenis]) }}" enctype="multipart/form-data" class="mt-4 flex flex-col sm:flex-row gap-4 items-end">
                    @csrf
                    <div class="flex-1 w-full">
                        <label for="berkas_csv" class="block text-sm font-semibold text-ink">Pilih Berkas CSV</label>
                        <input id="berkas_csv"
                               name="berkas_csv"
                               type="file"
                               accept=".csv,text/csv"
                               required
                               aria-describedby="bantuan-berkas-csv @error('berkas_csv') berkas_csv-error @enderror"
                               @error('berkas_csv') aria-invalid="true" @enderror
                               class="mt-1 block w-full text-sm text-ink file:me-4 file:py-2 file:px-4 file:rounded-control file:border-0 file:text-sm file:font-semibold file:bg-brand-soft file:text-brand hover:file:bg-brand-soft border border-control rounded-control p-1.5">
                        @error('berkas_csv')
                            <p id="berkas_csv-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center px-5 bg-brand text-paper text-sm font-semibold rounded-control hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                        Periksa &amp; Pratinjau
                    </button>
                </form>
            </section>

            @if ($preview)
                <section aria-labelledby="judul-pratinjau" class="bg-paper border-2 border-brand rounded-card p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-hairline pb-4">
                        <div>
                            {{-- Pratinjau baru: fokus dipindah ke judul agar pengguna keyboard dan pembaca layar langsung tiba di hasil (WCAG 2.4.3) --}}
                            <h2 id="judul-pratinjau"
                                tabindex="-1"
                                @if (session('preview_ready') && ! $errors->any()) x-data x-init="$nextTick(() => $el.focus())" @endif
                                class="text-lg font-semibold text-ink rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Tahap 2: Pratinjau Sebelum Simpan</h2>
                            <p class="text-sm text-mid-gray">Berkas: <strong class="text-ink">{{ $preview['nama_berkas'] }}</strong></p>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <form method="POST" action="{{ route('impor.cancel', ['jenis' => $jenis]) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center px-4 rounded-control border border-control bg-paper text-sm font-semibold text-ink hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                    Batalkan
                                </button>
                            </form>

                            <form method="POST" action="{{ route('impor.commit', ['jenis' => $jenis]) }}">
                                @csrf
                                <input type="hidden" name="preview_token" value="{{ $previewToken }}">
                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center px-5 rounded-control bg-pass text-sm font-semibold text-paper hover:bg-pass focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pass focus-visible:ring-offset-2">
                                    Simpan Data Valid ({{ $preview['jumlah_valid'] }} Baris)
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="rounded-card border border-hairline bg-surface-alt p-4">
                            <p class="text-xs font-semibold text-mid-gray">Total Baris Dibaca</p>
                            <p class="mt-1 text-2xl font-semibold text-ink">{{ $preview['total_baris'] }}</p>
                        </div>
                        <div class="rounded-card border border-pass bg-pass-bg p-4">
                            <p class="text-xs font-semibold text-pass">Baris Valid</p>
                            <p class="mt-1 text-2xl font-semibold text-pass">{{ $preview['jumlah_valid'] }}</p>
                        </div>
                        <div class="rounded-card border border-fail bg-fail-bg p-4">
                            <p class="text-xs font-semibold text-fail">Baris Ditolak / Tidak Valid</p>
                            <p class="mt-1 text-2xl font-semibold text-fail">{{ $preview['jumlah_ditolak'] }}</p>
                        </div>
                    </div>

                    @if (! empty($preview['warnings']))
                        <div class="rounded-card border border-warning bg-warning-bg px-4 py-3 text-sm text-warning">
                            <p class="font-semibold">Peringatan Validasi:</p>
                            <ul class="mt-1 list-disc list-inside space-y-1">
                                @foreach ($preview['warnings'] as $warning)
                                    <li>{{ $warning }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (! empty($preview['rejected_rows']))
                        <div>
                            <h3 class="text-sm font-semibold text-fail mb-2">Rincian Baris Ditolak ({{ count($preview['rejected_rows']) }})</h3>
                            <div class="overflow-x-auto border border-fail rounded-card focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-impor-show-1">
                                <table class="min-w-full divide-y divide-hairline text-sm">
                                    <caption id="tabel-impor-show-1" class="sr-only">Daftar baris CSV yang ditolak beserta alasan validasi</caption>
                                    <thead class="bg-fail-bg">
                                        <tr>
                                            <th scope="col" class="px-4 py-2 text-left font-semibold text-fail">Baris CSV</th>
                                            <th scope="col" class="px-4 py-2 text-left font-semibold text-fail">Data Ringkas</th>
                                            <th scope="col" class="px-4 py-2 text-left font-semibold text-fail">Alasan Penolakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-hairline bg-paper">
                                        @foreach ($preview['rejected_rows'] as $rej)
                                            <tr>
                                                <td class="px-4 py-2 font-semibold text-ink">Baris {{ $rej['baris'] }}</td>
                                                <td class="px-4 py-2 text-ink break-all">{{ $rej['ringkasan'] }}</td>
                                                <td class="px-4 py-2 text-fail">{{ $rej['alasan'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if (! empty($preview['valid_rows']))
                        <div>
                            <h3 class="text-sm font-semibold text-ink mb-2">Cuplikan Baris Valid (Maks. 20 Baris Pertama)</h3>
                            <div class="overflow-x-auto border border-hairline rounded-card focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-impor-show-2">
                                <table class="min-w-full divide-y divide-hairline text-xs">
                                    <caption id="tabel-impor-show-2" class="sr-only">Cuplikan baris CSV yang lolos validasi</caption>
                                    <thead class="bg-surface-alt">
                                        <tr>
                                            <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Baris</th>
                                            @if ($jenis === 'audit')
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Halaman</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Alat</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">WCAG / Level</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Tipe &amp; Hitung IA</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Selector Ternormalisasi</th>
                                            @elseif ($jenis === 'lighthouse')
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Halaman</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Perangkat</th>
                                                <th scope="col" class="px-3 py-2 text-center font-semibold text-ink">Percobaan</th>
                                                <th scope="col" class="px-3 py-2 text-right font-semibold text-ink">Skor</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Tanggal Uji</th>
                                            @else
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Situs</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Perangkat</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Tugas (1/2/3)</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-ink">Kelengkapan Butir</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-hairline bg-paper">
                                        @foreach (array_slice($preview['valid_rows'], 0, 20) as $row)
                                            <tr>
                                                <td class="px-3 py-2 font-semibold text-ink">{{ $row['baris'] }}</td>
                                                @if ($jenis === 'audit')
                                                    <td class="px-3 py-2 text-ink break-all">{{ $row['url_halaman'] }}</td>
                                                    <td class="px-3 py-2 text-ink font-medium">{{ $row['alat'] }}</td>
                                                    <td class="px-3 py-2 text-ink">{{ $row['kriteria_wcag'] ?? '-' }} ({{ $row['level'] }})</td>
                                                    <td class="px-3 py-2 text-ink">
                                                        {{ $row['tipe'] }},
                                                        <span class="font-semibold {{ $row['is_counted'] ? 'text-pass' : 'text-warning' }}">
                                                            {{ $row['is_counted'] ? 'Dihitung IA' : 'Tidak Dihitung' }}
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-2 font-mono text-ink break-all">{{ $row['selector_norm'] }}</td>
                                                @elseif ($jenis === 'lighthouse')
                                                    <td class="px-3 py-2 text-ink break-all">{{ $row['url_halaman'] }}</td>
                                                    <td class="px-3 py-2 text-ink">{{ ucfirst($row['perangkat']) }}</td>
                                                    <td class="px-3 py-2 text-center text-ink">{{ $row['percobaan'] }}</td>
                                                    <td class="px-3 py-2 text-right font-semibold text-ink">{{ \App\Support\NumberFormatter::format($row['skor']) }}</td>
                                                    <td class="px-3 py-2 text-ink">{{ $row['tanggal_uji'] }}</td>
                                                @else
                                                    <td class="px-3 py-2 text-ink break-all">{{ $row['url_situs'] }}</td>
                                                    <td class="px-3 py-2 text-ink">{{ ucfirst($row['perangkat']) }}</td>
                                                    <td class="px-3 py-2 text-ink">
                                                        {{ $row['tugas1'] ? 'Ya' : 'Tidak' }} / {{ $row['tugas2'] ? 'Ya' : 'Tidak' }} / {{ $row['tugas3'] ? 'Ya' : 'Tidak' }}
                                                    </td>
                                                    <td class="px-3 py-2 text-pass font-semibold">18 Nielsen + 10 SUS Lengkap</td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </section>
            @endif

            @if ($jenis === 'audit' && $recentAuditImports->isNotEmpty())
                <section aria-label="Riwayat impor audit terakhir" class="bg-paper border border-hairline rounded-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-hairline">
                        <h2 class="text-base font-semibold text-ink">Riwayat Impor Audit Terakhir</h2>
                    </div>
                    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-impor-show-3">
                        <table class="min-w-full divide-y divide-hairline text-sm">
                            <caption id="tabel-impor-show-3" class="sr-only">Daftar riwayat impor berkas audit aksesibilitas</caption>
                            <thead class="bg-surface-alt">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Berkas</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Alat</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Valid</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Ditolak</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Pengunggah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-hairline bg-paper">
                                @foreach ($recentAuditImports as $log)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-ink">{{ $log->nama_berkas }}</td>
                                        <td class="px-4 py-3 text-ink">{{ $log->alat }}</td>
                                        <td class="px-4 py-3 text-right text-pass font-semibold">{{ $log->jumlah_valid }}</td>
                                        <td class="px-4 py-3 text-right text-fail font-semibold">{{ $log->jumlah_ditolak }}</td>
                                        <td class="px-4 py-3 text-ink">{{ $log->user->name }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @elseif ($jenis === 'lighthouse')
                <div class="bg-paper border border-hairline rounded-card p-5 text-sm text-ink">
                    Total rekaman percobaan Lighthouse tersimpan saat ini: <strong class="text-ink">{{ $lighthouseTotalRuns }}</strong> rekaman.
                </div>
            @elseif ($jenis === 'survei' && $surveyStats)
                <div class="bg-paper border border-hairline rounded-card p-5 text-sm text-ink flex flex-wrap gap-6">
                    <span>Responden Valid Tersimpan: <strong class="text-pass">{{ $surveyStats['valid'] }}</strong></span>
                    <span>Responden Tidak Valid (Dikecualikan dari IU): <strong class="text-fail">{{ $surveyStats['tidak_valid'] }}</strong></span>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
