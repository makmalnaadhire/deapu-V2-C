<x-app-layout>
    <x-slot name="title">Ubah Situs</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Ubah Situs Layanan Publik</h1>
            <a href="{{ route('kelola.situs.index') }}" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control bg-paper text-sm font-semibold text-ink hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-paper border border-hairline rounded-card p-6">
                <x-ringkasan-galat class="mb-5" />
                <form method="POST" action="{{ route('kelola.situs.update', $website) }}" class="space-y-5" novalidate>
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="institution_id" class="block text-sm font-semibold text-ink">Instansi Pemilik</label>
                        <select id="institution_id" name="institution_id" @error('institution_id') aria-invalid="true" aria-describedby="institution_id-error" @enderror required class="mt-1 block w-full rounded border-control text-ink">
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}" @selected((string) old('institution_id', $website->institution_id) === (string) $institution->id)>
                                    [{{ $institution->region->kode }}] {{ $institution->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('institution_id')
                            <p id="institution_id-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="url" class="block text-sm font-semibold text-ink">URL Situs Utama</label>
                        <input id="url" name="url" @error('url') aria-invalid="true" aria-describedby="url-error" @enderror type="url" value="{{ old('url', $website->url) }}" required
                               class="mt-1 block w-full rounded border-control text-ink">
                        @error('url')
                            <p id="url-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="jenis" class="block text-sm font-semibold text-ink">Jenis Situs</label>
                        <select id="jenis" name="jenis" required class="mt-1 block w-full rounded border-control text-ink">
                            <option value="portal_utama" @selected(old('jenis', $website->jenis) === 'portal_utama')>Portal Utama Pemerintah Daerah</option>
                            <option value="perangkat_daerah" @selected(old('jenis', $website->jenis) === 'perangkat_daerah')>Situs Perangkat Daerah</option>
                        </select>
                    </div>

                    <div>
                        <input type="hidden" name="disurvei" value="0">
                        <label for="disurvei" class="inline-flex items-center">
                            <input id="disurvei" name="disurvei" type="checkbox" value="1" @checked(old('disurvei', $website->disurvei)) class="rounded border-control text-brand">
                            <span class="ms-2 text-sm font-medium text-ink">Ikut survei usability (IPP Penuh)</span>
                        </label>
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-semibold text-ink">Status Akses Situs</label>
                        <select id="status" name="status" required class="mt-1 block w-full rounded border-control text-ink">
                            <option value="aktif" @selected(old('status', $website->status) === 'aktif')>Aktif</option>
                            <option value="gagal_dimuat" @selected(old('status', $website->status) === 'gagal_dimuat')>Gagal Dimuat</option>
                        </select>
                    </div>

                    <div>
                        <label for="alasan_status" class="block text-sm font-semibold text-ink">Alasan Status (Wajib jika Gagal Dimuat)</label>
                        <textarea id="alasan_status" name="alasan_status" @error('alasan_status') aria-invalid="true" aria-describedby="alasan_status-error" @enderror rows="3" class="mt-1 block w-full rounded border-control text-ink">{{ old('alasan_status', $website->alasan_status) }}</textarea>
                        @error('alasan_status')
                            <p id="alasan_status-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tanggal_cek" class="block text-sm font-semibold text-ink">Tanggal Pengecekan</label>
                        <input id="tanggal_cek" name="tanggal_cek" type="date" value="{{ old('tanggal_cek', optional($website->tanggal_cek)->format('Y-m-d')) }}"
                               class="mt-1 block w-full rounded border-control text-ink">
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-hairline">
                        <a href="{{ route('kelola.situs.index') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control border border-control bg-paper px-4 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Batal</a>
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center px-4 rounded-control bg-brand text-sm font-semibold text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Perbarui Situs</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
