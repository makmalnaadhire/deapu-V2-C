<x-app-layout>
    <x-slot name="title">Ubah Wilayah</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Ubah Wilayah</h1>
            <a href="{{ route('kelola.wilayah.index') }}" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control bg-paper text-sm font-semibold text-ink hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-paper border border-hairline rounded-card p-6">
                <x-ringkasan-galat class="mb-5" />
                <form method="POST" action="{{ route('kelola.wilayah.update', $region) }}" class="space-y-5" novalidate>
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="kode" class="block text-sm font-semibold text-ink">Kode Wilayah</label>
                        <input id="kode" name="kode" @error('kode') aria-invalid="true" aria-describedby="kode-error" @enderror type="text" value="{{ old('kode', $region->kode) }}" required maxlength="20"
                               @error('kode') aria-invalid="true" aria-describedby="kode-error" @enderror
                               class="mt-1 block w-full rounded border-control text-ink focus:border-brand focus:ring-2 focus:ring-brand">
                        @error('kode')
                            <p id="kode-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="nama" class="block text-sm font-semibold text-ink">Nama Wilayah</label>
                        <input id="nama" name="nama" @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror type="text" value="{{ old('nama', $region->nama) }}" required
                               @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror
                               class="mt-1 block w-full rounded border-control text-ink focus:border-brand focus:ring-2 focus:ring-brand">
                        @error('nama')
                            <p id="nama-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-hairline">
                        <a href="{{ route('kelola.wilayah.index') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control border border-control bg-paper px-4 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Batal</a>
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center px-4 rounded-control bg-brand text-sm font-semibold text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Perbarui Wilayah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
