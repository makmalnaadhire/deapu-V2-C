<x-app-layout>
    <x-slot name="title">Kelola Pengguna</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-bold text-xl text-slate-900 leading-tight">
                    Kelola Akun Pengguna
                </h1>
                <p class="mt-1 text-sm text-slate-700">
                    Manajemen akun Peneliti dan Pengelola Portal (khusus peran Peneliti).
                </p>
            </div>
            <a href="{{ route('pengguna.create') }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-blue-800 border border-transparent rounded-md font-semibold text-sm text-white hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2 transition">
                Tambah Pengguna
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section aria-label="Filter daftar pengguna" class="bg-white border border-slate-200 rounded-lg p-4 shadow-sm">
                <form method="GET" action="{{ route('pengguna.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label for="cari" class="block text-sm font-semibold text-slate-800">Cari Nama atau Email</label>
                        <input id="cari"
                               name="cari"
                               type="search"
                               value="{{ request('cari') }}"
                               placeholder="Masukkan nama atau email..."
                               class="mt-1 block w-full rounded-md border-control text-sm text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                    </div>

                    <div>
                        <label for="peran" class="block text-sm font-semibold text-slate-800">Peran</label>
                        <select id="peran"
                                name="peran"
                                class="mt-1 block w-full rounded-md border-control text-sm text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="">Semua Peran</option>
                            <option value="peneliti" @selected(request('peran') === 'peneliti')>Peneliti</option>
                            <option value="pengelola" @selected(request('peran') === 'pengelola')>Pengelola</option>
                        </select>
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-semibold text-slate-800">Status Akun</label>
                        <select id="status"
                                name="status"
                                class="mt-1 block w-full rounded-md border-control text-sm text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="">Semua Status</option>
                            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-slate-800 text-white text-sm font-semibold rounded-md hover:bg-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                            Terapkan
                        </button>
                        <a href="{{ route('pengguna.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-slate-400 text-slate-800 text-sm font-semibold rounded-md hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                            Atur Ulang
                        </a>
                    </div>
                </form>
            </section>

            <section aria-label="Tabel daftar pengguna" class="bg-white border border-slate-200 rounded-lg shadow-sm overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink" tabindex="0" role="region" aria-labelledby="tabel-pengguna-index-1">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <caption id="tabel-pengguna-index-1" class="sr-only">Daftar akun pengguna sistem DEAPU</caption>
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Nama Lengkap</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Alamat Email</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Peran</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-slate-800">Status</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-slate-800">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($users as $pengguna)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-medium text-slate-900">
                                        {{ $pengguna->name }}
                                        @if ($pengguna->id === Auth::id())
                                            <span class="ms-1 text-xs font-semibold text-blue-800">(Anda)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-800">{{ $pengguna->email }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $pengguna->isPeneliti() ? 'bg-blue-100 text-blue-900' : 'bg-slate-200 text-slate-900' }}">
                                            {{ $pengguna->isPeneliti() ? 'Peneliti' : 'Pengelola' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $pengguna->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-900' }}">
                                            {{ $pengguna->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('pengguna.edit', $pengguna) }}" aria-label="Ubah akun {{ $pengguna->name }}"
                                               class="px-3 py-1.5 rounded-md border border-slate-400 text-xs font-semibold text-slate-800 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                                                Ubah
                                            </a>

                                            @if ($pengguna->id !== Auth::id())
                                                <form method="POST" action="{{ route('pengguna.toggle-status', $pengguna) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="px-3 py-1.5 rounded-md border text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 {{ $pengguna->is_active ? 'border-amber-600 text-amber-900 hover:bg-amber-50' : 'border-emerald-700 text-emerald-900 hover:bg-emerald-50' }}">
                                                        {{ $pengguna->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>

                                                <button type="button"
                                                        aria-label="Hapus akun {{ $pengguna->name }}"
                                                        x-data
                                                        @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-pengguna', action: @js(route('pengguna.destroy', $pengguna)), name: @js($pengguna->name.' ('.$pengguna->email.')') })"
                                                        class="px-3 py-1.5 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-700">
                                        Belum ada data pengguna yang cocok dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                        {{ $users->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>

    <x-confirm-delete-modal
        name="confirm-delete-pengguna"
        title="Konfirmasi Hapus Akun Pengguna"
        warning="Akun pengguna ini akan dihapus secara permanen dan tidak lagi dapat mengakses sistem DEAPU. Tindakan ini tidak dapat dibatalkan."
    />
</x-app-layout>
