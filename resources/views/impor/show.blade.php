<x-app-layout>
    <x-slot name="title">{{ $meta['judul'] }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">{{ $meta['judul'] }}</h1>
                <p class="mt-1 text-sm text-slate-700">{{ $meta['deskripsi'] }}</p>
            </div>
            <a href="{{ route('impor.template', ['jenis' => $jenis]) }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-white border border-blue-800 rounded-md font-semibold text-sm text-blue-900 hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                Unduh Templat CSV Baku
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <nav aria-label="Pilih jenis impor data" class="bg-white border border-slate-200 rounded-lg p-2 shadow-sm flex flex-wrap gap-2">
                <a href="{{ route('impor.show', ['jenis' => 'audit']) }}"
                   @if($jenis === 'audit') aria-current="page" @endif
                   class="px-3 py-2 rounded-md text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ $jenis === 'audit' ? 'bg-blue-800 text-white' : 'text-slate-800 hover:bg-slate-100' }}">
                    Audit Aksesibilitas
                </a>
                <a href="{{ route('impor.show', ['jenis' => 'lighthouse']) }}"
                   @if($jenis === 'lighthouse') aria-current="page" @endif
                   class="px-3 py-2 rounded-md text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ $jenis === 'lighthouse' ? 'bg-blue-800 text-white' : 'text-slate-800 hover:bg-slate-100' }}">
                    Performa Lighthouse
                </a>
                <a href="{{ route('impor.show', ['jenis' => 'survei']) }}"
                   @if($jenis === 'survei') aria-current="page" @endif
                   class="px-3 py-2 rounded-md text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ $jenis === 'survei' ? 'bg-blue-800 text-white' : 'text-slate-800 hover:bg-slate-100' }}">
                    Survei Usability
                </a>
            </nav>

            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('preview_ready'))
                <div role="status" class="rounded-lg border border-blue-300 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-900">
                    {{ session('preview_ready') }}
                </div>
            @endif

            @if (session('import_warnings') && count(session('import_warnings')) > 0)
                <div class="rounded-lg border border-amber-400 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    <p class="font-semibold">Peringatan Impor:</p>
                    <ul class="mt-1 list-disc list-inside space-y-1">
                        @foreach (session('import_warnings') as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-ringkasan-galat fallback="berkas_csv" title="Berkas belum dapat diproses" />

            <section aria-label="Formulir unggah berkas CSV" class="bg-white border border-slate-200 rounded-lg shadow-sm p-6">
                <h2 class="text-base font-bold text-slate-900">Tahap 1: Unggah Berkas CSV untuk Pratinjau</h2>
                <p id="bantuan-berkas-csv" class="mt-1 text-xs text-slate-700 break-words">
                    Header wajib: <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded text-slate-900">{{ implode(',', $meta['header']) }}</code>
                </p>

                <form method="POST" action="{{ route('impor.preview', ['jenis' => $jenis]) }}" enctype="multipart/form-data" class="mt-4 flex flex-col sm:flex-row gap-4 items-end">
                    @csrf
                    <div class="flex-1 w-full">
                        <label for="berkas_csv" class="block text-sm font-semibold text-slate-800">Pilih Berkas CSV</label>
                        <input id="berkas_csv"
                               name="berkas_csv"
                               type="file"
                               accept=".csv,text/csv"
                               required
                               aria-describedby="bantuan-berkas-csv @error('berkas_csv') berkas_csv-error @enderror"
                               @error('berkas_csv') aria-invalid="true" @enderror
                               class="mt-1 block w-full text-sm text-slate-900 file:me-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-900 hover:file:bg-blue-100 border border-control rounded-md p-1.5">
                        @error('berkas_csv')
                            <p id="berkas_csv-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-blue-800 text-white text-sm font-semibold rounded-md hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                        Periksa &amp; Pratinjau
                    </button>
                </form>
            </section>

            @if ($preview)
                <section aria-labelledby="judul-pratinjau" class="bg-white border-2 border-blue-700 rounded-lg shadow-sm p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-4">
                        <div>
                            {{-- Pratinjau baru: fokus dipindah ke judul agar pengguna keyboard dan pembaca layar langsung tiba di hasil (WCAG 2.4.3) --}}
                            <h2 id="judul-pratinjau"
                                tabindex="-1"
                                @if (session('preview_ready') && ! $errors->any()) x-data x-init="$nextTick(() => $el.focus())" @endif
                                class="text-lg font-bold text-slate-900 rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">Tahap 2: Pratinjau Sebelum Simpan</h2>
                            <p class="text-sm text-slate-700">Berkas: <strong class="text-slate-900">{{ $preview['nama_berkas'] }}</strong></p>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <form method="POST" action="{{ route('impor.cancel', ['jenis' => $jenis]) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-md border border-slate-400 bg-white text-sm font-semibold text-slate-800 hover:bg-slate-50">
                                    Batalkan
                                </button>
                            </form>

                            <form method="POST" action="{{ route('impor.commit', ['jenis' => $jenis]) }}">
                                @csrf
                                <input type="hidden" name="preview_token" value="{{ $previewToken }}">
                                <button type="submit" class="px-5 py-2 rounded-md bg-emerald-700 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                                    Simpan Data Valid ({{ $preview['jumlah_valid'] }} Baris)
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase text-slate-700">Total Baris Dibaca</p>
                            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $preview['total_baris'] }}</p>
                        </div>
                        <div class="rounded-lg border border-emerald-300 bg-emerald-50 p-4">
                            <p class="text-xs font-semibold uppercase text-emerald-900">Baris Valid</p>
                            <p class="mt-1 text-2xl font-bold text-emerald-900">{{ $preview['jumlah_valid'] }}</p>
                        </div>
                        <div class="rounded-lg border border-red-300 bg-red-50 p-4">
                            <p class="text-xs font-semibold uppercase text-red-900">Baris Ditolak / Tidak Valid</p>
                            <p class="mt-1 text-2xl font-bold text-red-900">{{ $preview['jumlah_ditolak'] }}</p>
                        </div>
                    </div>

                    @if (! empty($preview['warnings']))
                        <div class="rounded-lg border border-amber-400 bg-amber-50 px-4 py-3 text-sm text-amber-950">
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
                            <h3 class="text-sm font-bold text-red-900 mb-2">Rincian Baris Ditolak ({{ count($preview['rejected_rows']) }})</h3>
                            <div class="overflow-x-auto border border-red-200 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-impor-show-1">
                                <table class="min-w-full divide-y divide-red-200 text-sm">
                                    <caption id="tabel-impor-show-1" class="sr-only">Daftar baris CSV yang ditolak beserta alasan validasi</caption>
                                    <thead class="bg-red-50">
                                        <tr>
                                            <th scope="col" class="px-4 py-2 text-left font-semibold text-red-900">Baris CSV</th>
                                            <th scope="col" class="px-4 py-2 text-left font-semibold text-red-900">Data Ringkas</th>
                                            <th scope="col" class="px-4 py-2 text-left font-semibold text-red-900">Alasan Penolakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-red-100 bg-white">
                                        @foreach ($preview['rejected_rows'] as $rej)
                                            <tr>
                                                <td class="px-4 py-2 font-semibold text-slate-900">Baris {{ $rej['baris'] }}</td>
                                                <td class="px-4 py-2 text-slate-800 break-all">{{ $rej['ringkasan'] }}</td>
                                                <td class="px-4 py-2 text-red-800">{{ $rej['alasan'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if (! empty($preview['valid_rows']))
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 mb-2">Cuplikan Baris Valid (Maks. 20 Baris Pertama)</h3>
                            <div class="overflow-x-auto border border-slate-200 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-impor-show-2">
                                <table class="min-w-full divide-y divide-slate-200 text-xs">
                                    <caption id="tabel-impor-show-2" class="sr-only">Cuplikan baris CSV yang lolos validasi</caption>
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Baris</th>
                                            @if ($jenis === 'audit')
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Halaman</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Alat</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">WCAG / Level</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Tipe &amp; Hitung IA</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Selector Ternormalisasi</th>
                                            @elseif ($jenis === 'lighthouse')
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Halaman</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Perangkat</th>
                                                <th scope="col" class="px-3 py-2 text-center font-semibold text-slate-800">Percobaan</th>
                                                <th scope="col" class="px-3 py-2 text-right font-semibold text-slate-800">Skor</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Tanggal Uji</th>
                                            @else
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Situs</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Perangkat</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Tugas (1/2/3)</th>
                                                <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-800">Kelengkapan Butir</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 bg-white">
                                        @foreach (array_slice($preview['valid_rows'], 0, 20) as $row)
                                            <tr>
                                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $row['baris'] }}</td>
                                                @if ($jenis === 'audit')
                                                    <td class="px-3 py-2 text-slate-800 break-all">{{ $row['url_halaman'] }}</td>
                                                    <td class="px-3 py-2 text-slate-900 font-medium">{{ $row['alat'] }}</td>
                                                    <td class="px-3 py-2 text-slate-800">{{ $row['kriteria_wcag'] ?? '-' }} ({{ $row['level'] }})</td>
                                                    <td class="px-3 py-2 text-slate-800">
                                                        {{ $row['tipe'] }},
                                                        <span class="font-semibold {{ $row['is_counted'] ? 'text-emerald-800' : 'text-amber-900' }}">
                                                            {{ $row['is_counted'] ? 'Dihitung IA' : 'Tidak Dihitung' }}
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-2 font-mono text-slate-800 break-all">{{ $row['selector_norm'] }}</td>
                                                @elseif ($jenis === 'lighthouse')
                                                    <td class="px-3 py-2 text-slate-800 break-all">{{ $row['url_halaman'] }}</td>
                                                    <td class="px-3 py-2 text-slate-900">{{ ucfirst($row['perangkat']) }}</td>
                                                    <td class="px-3 py-2 text-center text-slate-900">{{ $row['percobaan'] }}</td>
                                                    <td class="px-3 py-2 text-right font-semibold text-slate-900">{{ \App\Support\NumberFormatter::format($row['skor']) }}</td>
                                                    <td class="px-3 py-2 text-slate-800">{{ $row['tanggal_uji'] }}</td>
                                                @else
                                                    <td class="px-3 py-2 text-slate-800 break-all">{{ $row['url_situs'] }}</td>
                                                    <td class="px-3 py-2 text-slate-900">{{ ucfirst($row['perangkat']) }}</td>
                                                    <td class="px-3 py-2 text-slate-800">
                                                        {{ $row['tugas1'] ? 'Ya' : 'Tidak' }} / {{ $row['tugas2'] ? 'Ya' : 'Tidak' }} / {{ $row['tugas3'] ? 'Ya' : 'Tidak' }}
                                                    </td>
                                                    <td class="px-3 py-2 text-emerald-800 font-semibold">18 Nielsen + 10 SUS Lengkap</td>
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
                <section aria-label="Riwayat impor audit terakhir" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200">
                        <h2 class="text-base font-bold text-slate-900">Riwayat Impor Audit Terakhir</h2>
                    </div>
                    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-impor-show-3">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <caption id="tabel-impor-show-3" class="sr-only">Daftar riwayat impor berkas audit aksesibilitas</caption>
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Berkas</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Alat</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Valid</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Ditolak</th>
                                    <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Pengunggah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @foreach ($recentAuditImports as $log)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $log->nama_berkas }}</td>
                                        <td class="px-4 py-3 text-slate-800">{{ $log->alat }}</td>
                                        <td class="px-4 py-3 text-right text-emerald-800 font-semibold">{{ $log->jumlah_valid }}</td>
                                        <td class="px-4 py-3 text-right text-red-800 font-semibold">{{ $log->jumlah_ditolak }}</td>
                                        <td class="px-4 py-3 text-slate-800">{{ $log->user->name }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @elseif ($jenis === 'lighthouse')
                <div class="bg-white border border-slate-200 rounded-lg p-5 shadow-sm text-sm text-slate-800">
                    Total rekaman percobaan Lighthouse tersimpan saat ini: <strong class="text-slate-900">{{ $lighthouseTotalRuns }}</strong> rekaman.
                </div>
            @elseif ($jenis === 'survei' && $surveyStats)
                <div class="bg-white border border-slate-200 rounded-lg p-5 shadow-sm text-sm text-slate-800 flex flex-wrap gap-6">
                    <span>Responden Valid Tersimpan: <strong class="text-emerald-800">{{ $surveyStats['valid'] }}</strong></span>
                    <span>Responden Tidak Valid (Dikecualikan dari IU): <strong class="text-red-800">{{ $surveyStats['tidak_valid'] }}</strong></span>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
