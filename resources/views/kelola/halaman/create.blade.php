<x-app-layout>
    <x-slot name="title">Tambah Halaman Uji</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="inline-flex min-h-[44px] items-center text-2xl font-semibold text-ink tracking-tight leading-tight">Tambah Halaman Uji</h1>
            <a href="{{ route('kelola.halaman.index', array_filter(['website_id' => $defaultWebsiteId])) }}" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control bg-paper text-sm font-semibold text-ink hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-paper border border-hairline rounded-card p-6">
                <x-ringkasan-galat class="mb-5" />
                <form method="POST" action="{{ route('kelola.halaman.store') }}" class="space-y-5" novalidate>
                    @csrf
                    <div>
                        <label for="website_id" class="block text-sm font-semibold text-ink">Situs</label>
                        <select id="website_id" name="website_id" @error('website_id') aria-invalid="true" aria-describedby="website_id-error" @enderror required class="mt-1 block w-full rounded border-control text-ink">
                            <option value="">-- Pilih Situs --</option>
                            @foreach ($websites as $site)
                                <option value="{{ $site->id }}" @selected((string) old('website_id', $defaultWebsiteId) === (string) $site->id)>
                                    [{{ $site->institution->region->kode }}] {{ $site->url }} ({{ $site->pages_count }}/5 halaman)
                                </option>
                            @endforeach
                        </select>
                        @error('website_id')
                            <p id="website_id-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="url" class="block text-sm font-semibold text-ink">URL Halaman</label>
                        <input id="url" name="url" @error('url') aria-invalid="true" aria-describedby="url-error" @enderror type="url" value="{{ old('url') }}" required placeholder="https://contoh.go.id/layanan-publik"
                               class="mt-1 block w-full rounded border-control text-ink">
                        <p class="mt-1 text-xs text-mid-gray">URL ternormalisasi (`url_norm`) akan dihitung otomatis untuk pencocokan impor CSV.</p>
                        @error('url')
                            <p id="url-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="tipe" class="block text-sm font-semibold text-ink">Tipe Halaman</label>
                            <select id="tipe" name="tipe" @error('tipe') aria-invalid="true" aria-describedby="tipe-error" @enderror required class="mt-1 block w-full rounded border-control text-ink">
                                <option value="beranda" @selected(old('tipe') === 'beranda')>Beranda (maks. 1)</option>
                                <option value="layanan" @selected(old('tipe', 'layanan') === 'layanan')>Layanan (maks. 4)</option>
                            </select>
                            @error('tipe')
                                <p id="tipe-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="urutan" class="block text-sm font-semibold text-ink">Urutan (1–5)</label>
                            <select id="urutan" name="urutan" @error('urutan') aria-invalid="true" aria-describedby="urutan-error" @enderror required class="mt-1 block w-full rounded border-control text-ink">
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" @selected((int) old('urutan', 1) === $i)>Halaman ke-{{ $i }}</option>
                                @endfor
                            </select>
                            @error('urutan')
                                <p id="urutan-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-hairline">
                        <a href="{{ route('kelola.halaman.index', array_filter(['website_id' => $defaultWebsiteId])) }}" class="inline-flex min-h-[44px] items-center justify-center px-4 rounded-control border border-control text-sm font-semibold text-ink hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Batal</a>
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center px-4 rounded-control bg-brand text-sm font-semibold text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Simpan Halaman</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
