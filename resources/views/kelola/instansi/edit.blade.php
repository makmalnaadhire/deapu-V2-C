<x-app-layout>
    <x-slot name="title">Ubah Instansi</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="font-bold text-xl text-slate-900 leading-tight">Ubah Instansi</h1>
            <a href="{{ route('kelola.instansi.index') }}" class="px-3 py-2 rounded-md border border-slate-400 bg-white text-sm font-semibold text-slate-800 hover:bg-slate-50">Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white border border-slate-200 rounded-lg shadow-sm p-6">
                <x-ringkasan-galat class="mb-5" />
                <form method="POST" action="{{ route('kelola.instansi.update', $institution) }}" class="space-y-5" novalidate>
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="region_id" class="block text-sm font-semibold text-slate-800">Wilayah</label>
                        <select id="region_id" name="region_id" @error('region_id') aria-invalid="true" aria-describedby="region_id-error" @enderror required class="mt-1 block w-full rounded-md border-control text-slate-900">
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" @selected((string) old('region_id', $institution->region_id) === (string) $region->id)>{{ $region->kode }}: {{ $region->nama }}</option>
                            @endforeach
                        </select>
                        @error('region_id')
                            <p id="region_id-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="nama" class="block text-sm font-semibold text-slate-800">Nama Instansi</label>
                        <input id="nama" name="nama" @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror type="text" value="{{ old('nama', $institution->nama) }}" required class="mt-1 block w-full rounded-md border-control text-slate-900">
                        @error('nama')
                            <p id="nama-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="jenis" class="block text-sm font-semibold text-slate-800">Jenis Instansi</label>
                        <select id="jenis" name="jenis" @error('jenis') aria-invalid="true" aria-describedby="jenis-error" @enderror required class="mt-1 block w-full rounded-md border-control text-slate-900">
                            <option value="pemda" @selected(old('jenis', $institution->jenis) === 'pemda')>Pemerintah Daerah</option>
                            <option value="perangkat_daerah" @selected(old('jenis', $institution->jenis) === 'perangkat_daerah')>Perangkat Daerah</option>
                        </select>
                        @error('jenis')
                            <p id="jenis-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-200">
                        <a href="{{ route('kelola.instansi.index') }}" class="px-4 py-2 rounded-md border border-slate-400 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</a>
                        <button type="submit" class="px-4 py-2 rounded-md bg-blue-800 text-sm font-semibold text-white hover:bg-blue-900">Perbarui Instansi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
