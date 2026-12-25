<x-app-layout>
    <x-slot name="title">Ubah Instansi</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">Ubah Instansi</h1>
            <a href="{{ route('kelola.instansi.index') }}" class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control bg-paper text-sm font-semibold text-ink hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-paper border border-hairline rounded-card p-6">
                <x-ringkasan-galat class="mb-5" />
                <form method="POST" action="{{ route('kelola.instansi.update', $institution) }}" class="space-y-5" novalidate>
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="region_id" class="block text-sm font-semibold text-ink">Wilayah</label>
                        <select id="region_id" name="region_id" @error('region_id') aria-invalid="true" aria-describedby="region_id-error" @enderror required class="mt-1 block w-full rounded border-control text-ink">
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" @selected((string) old('region_id', $institution->region_id) === (string) $region->id)>{{ $region->kode }}: {{ $region->nama }}</option>
                            @endforeach
                        </select>
                        @error('region_id')
                            <p id="region_id-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="nama" class="block text-sm font-semibold text-ink">Nama Instansi</label>
                        <input id="nama" name="nama" @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror type="text" value="{{ old('nama', $institution->nama) }}" required class="mt-1 block w-full rounded border-control text-ink">
                        @error('nama')
                            <p id="nama-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="jenis" class="block text-sm font-semibold text-ink">Jenis Instansi</label>
                        <select id="jenis" name="jenis" @error('jenis') aria-invalid="true" aria-describedby="jenis-error" @enderror required class="mt-1 block w-full rounded border-control text-ink">
                            <option value="pemda" @selected(old('jenis', $institution->jenis) === 'pemda')>Pemerintah Daerah</option>
                            <option value="perangkat_daerah" @selected(old('jenis', $institution->jenis) === 'perangkat_daerah')>Perangkat Daerah</option>
                        </select>
                        @error('jenis')
                            <p id="jenis-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-hairline">
                        <a href="{{ route('kelola.instansi.index') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control border border-control bg-paper px-4 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Batal</a>
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center px-4 rounded-control bg-brand text-sm font-semibold text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Perbarui Instansi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
