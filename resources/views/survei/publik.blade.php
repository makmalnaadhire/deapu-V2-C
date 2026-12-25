<x-public-survey-layout :title="'Survei Usability '.$website->institution->nama.' | DEAPU'">
    <div class="space-y-5">
        <section aria-label="Informasi portal yang dinilai" class="bg-paper border border-hairline rounded-card p-4 sm:p-5">
            <p class="text-xs font-semibold text-brand">{{ $website->institution->region->nama }}</p>
            <h2 class="mt-1 text-base sm:text-lg font-semibold text-ink">{{ $website->institution->nama }}</h2>
            <p class="mt-1 text-sm text-mid-gray break-all">
                Portal yang dinilai:
                <a href="{{ $website->url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand underline underline-offset-4 hover:text-brand-strong">
                    {{ $website->url }}
                </a>
            </p>
        </section>

        @if (session('survey_submitted'))
            <section role="status" aria-live="polite" class="bg-pass-bg border-2 border-pass rounded-card p-5 text-pass space-y-2">
                <h2 class="text-lg font-semibold">Survei Berhasil Dikirim</h2>
                <p class="text-sm leading-relaxed">{{ session('survey_submitted') }}</p>
            </section>
        @elseif (session('ineligible_message'))
            <section role="status" aria-live="polite" class="bg-warning-bg border-2 border-warning rounded-card p-5 text-warning space-y-2">
                <h2 class="text-lg font-semibold">Kriteria Partisipasi Belum Terpenuhi</h2>
                <p class="text-sm leading-relaxed">{{ session('ineligible_message') }}</p>
            </section>
        @else
            @php
                // Tautan ringkasan galat menuju opsi pertama setiap kelompok jawaban.
                $targetGalat = [
                    'persetujuan' => 'persetujuan',
                    'usia_minimal_17' => 'usia_ya',
                    'berkepentingan' => 'berkepentingan_ya',
                    'perangkat' => 'perangkat_seluler',
                    'nielsen' => 'nielsen_1_1',
                    'sus' => 'sus_1_1',
                ];
                foreach (array_keys($skenarioTugas) as $kunciTugas) {
                    $targetGalat[$kunciTugas] = $kunciTugas.'_ya';
                }
                foreach (array_keys($butirNielsen) as $n) {
                    $targetGalat["nielsen.{$n}"] = "nielsen_{$n}_1";
                }
                foreach (array_keys($butirSus) as $n) {
                    $targetGalat["sus.{$n}"] = "sus_{$n}_1";
                }

                // Daftar 28 butir untuk penghitung dan validasi klien. Kode mengikuti label legenda (N7, SUS1).
                $daftarButir = [];
                foreach (array_keys($butirNielsen) as $n) {
                    $daftarButir[] = ['kode' => "N{$n}", 'nama' => "nielsen[{$n}]", 'id' => "nielsen_{$n}_1", 'kunci' => "nielsen-{$n}"];
                }
                foreach (array_keys($butirSus) as $n) {
                    $daftarButir[] = ['kode' => "SUS{$n}", 'nama' => "sus[{$n}]", 'id' => "sus_{$n}_1", 'kunci' => "sus-{$n}"];
                }
            @endphp
            <x-ringkasan-galat :targets="$targetGalat" title="Mohon periksa kembali isian berikut" />

            <form method="POST"
                  action="{{ route('survei.publik.store', ['token' => $website->survey_token]) }}"
                  x-data="deapuSurvei(@js(old('usia_minimal_17', '')), @js(old('berkepentingan', '')), @js($daftarButir))"
                  @change="hitungUlang()"
                  @submit="kirim($event)"
                  class="space-y-5"
                  novalidate>
                @csrf

                <!-- Ringkasan butir kosong dari validasi klien (WCAG 3.3.1, 2.4.3) -->
                <div x-show="kosong.length > 0"
                     x-cloak
                     id="ringkasan-butir-kosong"
                     x-ref="ringkasanKosong"
                     tabindex="-1"
                     aria-labelledby="ringkasan-butir-kosong-judul"
                     class="rounded-card border border-fail bg-fail-bg p-4 text-sm text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                    <h2 id="ringkasan-butir-kosong-judul" class="text-sm font-semibold text-fail">
                        <span x-text="kosong.length"></span> butir belum dijawab
                    </h2>
                    <p class="mt-1 text-ink">Pilih satu nilai pada setiap butir berikut, lalu kirim kembali.</p>
                    <ul class="mt-2 grid grid-cols-2 gap-x-4 sm:grid-cols-3">
                        <template x-for="item in kosong" :key="item.kunci">
                            <li>
                                <a :href="'#' + item.id"
                                   @click.prevent="fokusButir(item)"
                                   class="inline-flex min-h-[44px] items-center text-brand underline underline-offset-4 hover:text-brand-strong rounded-control hover:text-fail focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                                   x-text="item.kode + ' belum dijawab'"></a>
                            </li>
                        </template>
                    </ul>
                </div>

                <!-- Tahap 1: Lembar Persetujuan -->
                <section aria-labelledby="judul-persetujuan" class="bg-paper border border-hairline rounded-card p-4 sm:p-5 space-y-3">
                    <h2 id="judul-persetujuan" class="text-base font-semibold text-ink">1. Lembar Persetujuan (Informed Consent)</h2>
                    <p class="text-sm text-ink leading-relaxed">
                        Partisipasi Anda bersifat sukarela untuk kepentingan penelitian akademik evaluasi aksesibilitas, performa, dan usability portal layanan publik kawasan penyangga IKN.
                        <strong>Survei ini sepenuhnya anonim</strong>: kami tidak meminta atau menyimpan nama, alamat email, nomor telepon, maupun alamat IP Anda.
                    </p>
                    <div class="pt-1">
                        <label for="persetujuan" class="inline-flex items-start gap-3 cursor-pointer">
                            <input id="persetujuan"
                                   name="persetujuan"
                                   type="checkbox"
                                   value="1"
                                   @checked(old('persetujuan'))
                                   @error('persetujuan') aria-invalid="true" aria-describedby="galat-persetujuan" @enderror
                                   required
                                   class="mt-1 h-5 w-5 rounded border-control text-brand focus:ring-2 focus:ring-brand">
                            <span class="text-sm font-semibold text-ink">
                                Saya telah membaca informasi di atas dan setuju berpartisipasi secara sukarela dalam survei anonim ini.
                            </span>
                        </label>
                        @error('persetujuan')
                            <p id="galat-persetujuan" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                <!-- Tahap 2: Verifikasi Kriteria -->
                <section aria-labelledby="judul-kriteria" class="bg-paper border border-hairline rounded-card p-4 sm:p-5 space-y-4">
                    <h2 id="judul-kriteria" class="text-base font-semibold text-ink">2. Verifikasi Kriteria Responden</h2>

                    <fieldset class="space-y-2">
                        <legend class="text-sm font-semibold text-ink">
                            Apakah Anda berusia minimal 17 tahun?
                        </legend>
                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <label for="usia_ya" class="flex items-center gap-2 rounded-control border border-hairline px-3 py-2.5 cursor-pointer hover:bg-surface-alt">
                                <input id="usia_ya" type="radio" @error('usia_minimal_17') aria-invalid="true" aria-describedby="galat-usia_minimal_17" @enderror name="usia_minimal_17" value="ya" x-model="usia" @checked(old('usia_minimal_17') === 'ya') required class="h-4 w-4 text-brand focus:ring-brand">
                                <span class="text-sm font-medium text-ink">Ya (≥ 17 tahun)</span>
                            </label>
                            <label for="usia_tidak" class="flex items-center gap-2 rounded-control border border-hairline px-3 py-2.5 cursor-pointer hover:bg-surface-alt">
                                <input id="usia_tidak" type="radio" @error('usia_minimal_17') aria-invalid="true" aria-describedby="galat-usia_minimal_17" @enderror name="usia_minimal_17" value="tidak" x-model="usia" @checked(old('usia_minimal_17') === 'tidak') class="h-4 w-4 text-brand focus:ring-brand">
                                <span class="text-sm font-medium text-ink">Tidak (&lt; 17 tahun)</span>
                            </label>
                        </div>
                        @error('usia_minimal_17')
                            <p id="galat-usia_minimal_17" class="text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <fieldset class="space-y-2">
                        <legend class="text-sm font-semibold text-ink">
                            Apakah Anda masyarakat/pengguna yang berkepentingan menggunakan layanan publik daerah ini?
                        </legend>
                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <label for="berkepentingan_ya" class="flex items-center gap-2 rounded-control border border-hairline px-3 py-2.5 cursor-pointer hover:bg-surface-alt">
                                <input id="berkepentingan_ya" type="radio" @error('berkepentingan') aria-invalid="true" aria-describedby="galat-berkepentingan" @enderror name="berkepentingan" value="ya" x-model="berkepentingan" @checked(old('berkepentingan') === 'ya') required class="h-4 w-4 text-brand focus:ring-brand">
                                <span class="text-sm font-medium text-ink">Ya, berkepentingan</span>
                            </label>
                            <label for="berkepentingan_tidak" class="flex items-center gap-2 rounded-control border border-hairline px-3 py-2.5 cursor-pointer hover:bg-surface-alt">
                                <input id="berkepentingan_tidak" type="radio" @error('berkepentingan') aria-invalid="true" aria-describedby="galat-berkepentingan" @enderror name="berkepentingan" value="tidak" x-model="berkepentingan" @checked(old('berkepentingan') === 'tidak') class="h-4 w-4 text-brand focus:ring-brand">
                                <span class="text-sm font-medium text-ink">Tidak</span>
                            </label>
                        </div>
                        @error('berkepentingan')
                            <p id="galat-berkepentingan" class="text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    {{-- Wilayah alert selalu ada di DOM agar perubahan isi dibacakan pembaca layar --}}
                    <div role="alert">
                        <div x-show="tidakMemenuhi" x-cloak class="rounded-control border border-warning bg-warning-bg p-3 text-sm text-warning">
                            Maaf, survei ini hanya diperuntukkan bagi responden berusia minimal 17 tahun dan berkepentingan terhadap layanan publik terkait. Anda tidak perlu mengisi kuesioner di bawah ini.
                        </div>
                    </div>
                </section>

                <!-- Tahap 3: Perangkat & 3 Skenario Tugas -->
                <div x-show="!tidakMemenuhi" class="space-y-5">
                    <section aria-labelledby="judul-perangkat" class="bg-paper border border-hairline rounded-card p-4 sm:p-5 space-y-4">
                        <h2 id="judul-perangkat" class="text-base font-semibold text-ink">3. Perangkat &amp; 3 Skenario Tugas</h2>

                        <fieldset class="space-y-2">
                            <legend class="text-sm font-semibold text-ink">Perangkat yang Anda gunakan saat membuka portal:</legend>
                            <div class="grid grid-cols-2 gap-3 pt-1">
                                <label for="perangkat_seluler" class="flex items-center gap-2 rounded-control border border-hairline px-3 py-2.5 cursor-pointer hover:bg-surface-alt">
                                    <input id="perangkat_seluler" type="radio" @error('perangkat') aria-invalid="true" aria-describedby="galat-perangkat" @enderror name="perangkat" value="seluler" @checked(old('perangkat') === 'seluler') class="h-4 w-4 text-brand focus:ring-brand">
                                    <span class="text-sm font-medium text-ink">Seluler (HP)</span>
                                </label>
                                <label for="perangkat_komputer" class="flex items-center gap-2 rounded-control border border-hairline px-3 py-2.5 cursor-pointer hover:bg-surface-alt">
                                    <input id="perangkat_komputer" type="radio" @error('perangkat') aria-invalid="true" aria-describedby="galat-perangkat" @enderror name="perangkat" value="komputer" @checked(old('perangkat') === 'komputer') class="h-4 w-4 text-brand focus:ring-brand">
                                    <span class="text-sm font-medium text-ink">Komputer / Laptop</span>
                                </label>
                            </div>
                            @error('perangkat')
                                <p id="galat-perangkat" class="text-sm font-medium text-fail">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        @foreach ($skenarioTugas as $keyTugas => $deskripsiTugas)
                            <fieldset class="space-y-2 pt-2 border-t border-hairline">
                                <legend class="text-sm font-semibold text-ink">{{ $deskripsiTugas }}</legend>
                                <div class="grid grid-cols-2 gap-3 pt-1">
                                    <label for="{{ $keyTugas }}_ya" class="flex items-center gap-2 rounded-control border border-hairline px-3 py-2.5 cursor-pointer hover:bg-surface-alt">
                                        <input id="{{ $keyTugas }}_ya" type="radio" @error($keyTugas) aria-invalid="true" aria-describedby="galat-{{ $keyTugas }}" @enderror name="{{ $keyTugas }}" value="1" @checked((string) old($keyTugas) === '1') class="h-4 w-4 text-brand focus:ring-brand">
                                        <span class="text-sm font-medium text-ink">Berhasil</span>
                                    </label>
                                    <label for="{{ $keyTugas }}_tidak" class="flex items-center gap-2 rounded-control border border-hairline px-3 py-2.5 cursor-pointer hover:bg-surface-alt">
                                        <input id="{{ $keyTugas }}_tidak" type="radio" @error($keyTugas) aria-invalid="true" aria-describedby="galat-{{ $keyTugas }}" @enderror name="{{ $keyTugas }}" value="0" @checked((string) old($keyTugas) === '0') class="h-4 w-4 text-brand focus:ring-brand">
                                        <span class="text-sm font-medium text-ink">Tidak Berhasil</span>
                                    </label>
                                </div>
                                @error($keyTugas)
                                    <p id="galat-{{ $keyTugas }}" class="text-sm font-medium text-fail">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        @endforeach
                    </section>

                    <!-- Tahap 4: 18 Butir Heuristik Nielsen -->
                    <section aria-labelledby="judul-nielsen" class="bg-paper border border-hairline rounded-card p-4 sm:p-5 space-y-4">
                        <div>
                            <h2 id="judul-nielsen" class="text-base font-semibold text-ink">4. Penilaian Heuristik Nielsen (18 Butir)</h2>
                            <p class="mt-1 text-xs text-mid-gray">
                                Skala: <strong>1</strong> = Sangat Tidak Setuju, <strong>2</strong> = Tidak Setuju, <strong>3</strong> = Netral, <strong>4</strong> = Setuju, <strong>5</strong> = Sangat Setuju.
                            </p>
                        </div>

                        @foreach ($butirNielsen as $nomor => $pernyataan)
                            <fieldset class="pt-3 border-t border-hairline space-y-2"
                                      :aria-invalid="tandai('nielsen-{{ $nomor }}') ? 'true' : false"
                                      :aria-describedby="tandai('nielsen-{{ $nomor }}') ? 'belum-nielsen-{{ $nomor }}' : false">
                                <legend class="text-sm font-medium text-ink leading-snug">
                                    <span class="font-semibold text-brand">N{{ $nomor }}.</span> {{ $pernyataan }}
                                </legend>
                                <div class="grid grid-cols-5 gap-1.5 sm:gap-2 pt-1">
                                    @foreach ($skalaLikert as $nilai => $labelSkala)
                                        <label for="nielsen_{{ $nomor }}_{{ $nilai }}"
                                               class="flex flex-col items-center justify-center min-h-[44px] rounded-control border border-hairline px-1 py-2 text-center cursor-pointer hover:bg-brand-soft has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                                            <input id="nielsen_{{ $nomor }}_{{ $nilai }}"
                                                   type="radio"
                                                   name="nielsen[{{ $nomor }}]"
                                                   @error("nielsen.{$nomor}") aria-invalid="true" aria-describedby="galat-nielsen-{{ $nomor }}" @enderror
                                                   value="{{ $nilai }}"
                                                   aria-label="Nielsen {{ $nomor }}: {{ $nilai }} - {{ $labelSkala }}"
                                                   @checked((string) old("nielsen.{$nomor}") === (string) $nilai)
                                                   class="h-4 w-4 text-brand focus:ring-brand">
                                            <span class="mt-1 text-xs font-semibold text-ink">{{ $nilai }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <p x-show="tandai('nielsen-{{ $nomor }}')" x-cloak id="belum-nielsen-{{ $nomor }}" class="text-sm font-medium text-fail">Belum dijawab</p>
                                @error("nielsen.{$nomor}")
                                    <p id="galat-nielsen-{{ $nomor }}" class="text-sm font-medium text-fail">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        @endforeach
                    </section>

                    <!-- Tahap 5: 10 Butir SUS -->
                    <section aria-labelledby="judul-sus" class="bg-paper border border-hairline rounded-card p-4 sm:p-5 space-y-4">
                        <div>
                            <h2 id="judul-sus" class="text-base font-semibold text-ink">5. System Usability Scale / SUS (10 Butir)</h2>
                            <p class="mt-1 text-xs text-mid-gray">
                                Skala: <strong>1</strong> = Sangat Tidak Setuju hingga <strong>5</strong> = Sangat Setuju.
                            </p>
                        </div>

                        @foreach ($butirSus as $nomor => $pernyataan)
                            <fieldset class="pt-3 border-t border-hairline space-y-2"
                                      :aria-invalid="tandai('sus-{{ $nomor }}') ? 'true' : false"
                                      :aria-describedby="tandai('sus-{{ $nomor }}') ? 'belum-sus-{{ $nomor }}' : false">
                                <legend class="text-sm font-medium text-ink leading-snug">
                                    <span class="font-semibold text-brand">SUS{{ $nomor }}.</span> {{ $pernyataan }}
                                </legend>
                                <div class="grid grid-cols-5 gap-1.5 sm:gap-2 pt-1">
                                    @foreach ($skalaLikert as $nilai => $labelSkala)
                                        <label for="sus_{{ $nomor }}_{{ $nilai }}"
                                               class="flex flex-col items-center justify-center min-h-[44px] rounded-control border border-hairline px-1 py-2 text-center cursor-pointer hover:bg-brand-soft has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                                            <input id="sus_{{ $nomor }}_{{ $nilai }}"
                                                   type="radio"
                                                   name="sus[{{ $nomor }}]"
                                                   @error("sus.{$nomor}") aria-invalid="true" aria-describedby="galat-sus-{{ $nomor }}" @enderror
                                                   value="{{ $nilai }}"
                                                   aria-label="SUS {{ $nomor }}: {{ $nilai }} - {{ $labelSkala }}"
                                                   @checked((string) old("sus.{$nomor}") === (string) $nilai)
                                                   class="h-4 w-4 text-brand focus:ring-brand">
                                            <span class="mt-1 text-xs font-semibold text-ink">{{ $nilai }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <p x-show="tandai('sus-{{ $nomor }}')" x-cloak id="belum-sus-{{ $nomor }}" class="text-sm font-medium text-fail">Belum dijawab</p>
                                @error("sus.{$nomor}")
                                    <p id="galat-sus-{{ $nomor }}" class="text-sm font-medium text-fail">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        @endforeach
                    </section>

                    <!-- Bilah penghitung yang menempel di bawah layar selama bagian kuesioner tampil.
                         Teks biasa tanpa wilayah live agar pembaca layar tidak membacakan setiap perubahan. -->
                    <div data-bilah-survei class="sticky bottom-0 z-20 -mx-3 border-t border-hairline bg-paper px-3 py-3 sm:mx-0 sm:rounded-card sm:border">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium text-ink tabular-nums">
                                <span x-text="terjawab">0</span> dari {{ count($daftarButir) }} butir terjawab
                            </p>
                            <button type="submit"
                                    class="inline-flex min-h-[44px] items-center justify-center shrink-0 rounded-control bg-brand px-4 text-sm font-semibold text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                Kirim Jawaban
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Bila tidak memenuhi kriteria, kuesioner disembunyikan dan jawaban verifikasi tetap dapat dikirim. -->
                <div x-show="tidakMemenuhi" x-cloak class="pt-2">
                    <button type="submit"
                            class="inline-flex min-h-[44px] items-center justify-center w-full py-3 px-5 rounded-control bg-brand text-paper text-sm sm:text-base font-semibold hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                        Kirim Jawaban
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-public-survey-layout>
