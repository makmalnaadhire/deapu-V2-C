<x-app-layout>
    <x-slot name="title">Ubah Wilayah</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="font-bold text-xl text-slate-900 leading-tight">Ubah Wilayah</h1>
            <a href="{{ route('kelola.wilayah.index') }}" class="px-3 py-2 rounded-md border border-slate-400 bg-white text-sm font-semibold text-slate-800 hover:bg-slate-50">Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white border border-slate-200 rounded-lg shadow-sm p-6">
                <x-ringkasan-galat class="mb-5" />
                <form method="POST" action="{{ route('kelola.wilayah.update', $region) }}" class="space-y-5" novalidate>
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="kode" class="block text-sm font-semibold text-slate-800">Kode Wilayah</label>
                        <input id="kode" name="kode" @error('kode') aria-invalid="true" aria-describedby="kode-error" @enderror type="text" value="{{ old('kode', $region->kode) }}" required maxlength="20"
                               @error('kode') aria-invalid="true" aria-describedby="kode-error" @enderror
                               class="mt-1 block w-full rounded-md border-control text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                        @error('kode')
                            <p id="kode-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="nama" class="block text-sm font-semibold text-slate-800">Nama Wilayah</label>
                        <input id="nama" name="nama" @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror type="text" value="{{ old('nama', $region->nama) }}" required
                               @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror
                               class="mt-1 block w-full rounded-md border-control text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                        @error('nama')
                            <p id="nama-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-200">
                        <a href="{{ route('kelola.wilayah.index') }}" class="px-4 py-2 rounded-md border border-slate-400 text-sm font-semibold text-slate-800 hover:bg-slate-50">Batal</a>
                        <button type="submit" class="px-4 py-2 rounded-md bg-blue-800 text-sm font-semibold text-white hover:bg-blue-900">Perbarui Wilayah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
