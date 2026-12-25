<x-app-layout>
    <x-slot name="title">Kelola Pengguna</x-slot>

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">
                    Kelola Akun Pengguna
                </h1>
                <p class="mt-1 text-sm text-mid-gray">
                    Manajemen akun Peneliti dan Pengelola Portal (khusus peran Peneliti).
                </p>
            </div>
            <a href="{{ route('pengguna.create') }}"
               class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-4 bg-brand border border-transparent rounded-control font-semibold text-sm text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 transition">
                Tambah Pengguna
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-card border border-pass bg-pass-bg px-4 py-3 text-sm font-medium text-pass">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-card border border-fail bg-fail-bg px-4 py-3 text-sm font-medium text-fail">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section aria-label="Filter daftar pengguna" class="bg-paper border border-hairline rounded-card p-4">
                <form method="GET" action="{{ route('pengguna.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label for="cari" class="block text-sm font-semibold text-ink">Cari Nama atau Email</label>
                        <input id="cari"
                               name="cari"
                               type="search"
                               value="{{ request('cari') }}"
                               placeholder="Masukkan nama atau email..."
                               class="mt-1 block w-full rounded-control border-control text-sm text-ink focus:border-brand focus:ring-2 focus:ring-brand">
                    </div>

                    <div>
                        <label for="peran" class="block text-sm font-semibold text-ink">Peran</label>
                        <select id="peran"
                                name="peran"
                                class="mt-1 block w-full rounded-control border-control text-sm text-ink focus:border-brand focus:ring-2 focus:ring-brand">
                            <option value="">Semua Peran</option>
                            <option value="peneliti" @selected(request('peran') === 'peneliti')>Peneliti</option>
                            <option value="pengelola" @selected(request('peran') === 'pengelola')>Pengelola</option>
                        </select>
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-semibold text-ink">Status Akun</label>
                        <select id="status"
                                name="status"
                                class="mt-1 block w-full rounded-control border-control text-sm text-ink focus:border-brand focus:ring-2 focus:ring-brand">
                            <option value="">Semua Status</option>
                            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap px-4 bg-brand text-paper text-sm font-semibold rounded-control hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            Terapkan
                        </button>
                        <a href="{{ route('pengguna.index') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap px-4 bg-paper border border-control text-ink text-sm font-semibold rounded-control hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            Atur Ulang
                        </a>
                    </div>
                </form>
            </section>

            <section aria-label="Tabel daftar pengguna" class="bg-paper border border-hairline rounded-card overflow-hidden">
                <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand" tabindex="0" role="region" aria-labelledby="tabel-pengguna-index-1">
                    <table class="min-w-full divide-y divide-hairline text-sm">
                        <caption id="tabel-pengguna-index-1" class="sr-only">Daftar akun pengguna sistem DEAPU</caption>
                        <thead class="bg-surface-alt">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Nama Lengkap</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Alamat Email</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Peran</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-ink">Status</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold text-ink">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline bg-paper">
                            @forelse ($users as $pengguna)
                                <tr class="hover:bg-surface-alt">
                                    <td class="px-4 py-3 font-medium text-ink">
                                        {{ $pengguna->name }}
                                        @if ($pengguna->id === Auth::id())
                                            <span class="ms-1 text-xs font-semibold text-brand">(Anda)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-ink">{{ $pengguna->email }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-control px-2.5 py-0.5 text-xs font-semibold {{ $pengguna->isPeneliti() ? 'bg-brand-soft text-brand' : 'bg-canvas text-ink' }}">
                                            {{ $pengguna->isPeneliti() ? 'Peneliti' : 'Pengelola' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-control px-2.5 py-0.5 text-xs font-semibold {{ $pengguna->is_active ? 'bg-pass-bg text-pass' : 'bg-fail-bg text-fail' }}">
                                            {{ $pengguna->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('pengguna.edit', $pengguna) }}" aria-label="Ubah akun {{ $pengguna->name }}"
                                               class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-control text-xs font-semibold text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                                Ubah
                                            </a>

                                            @if ($pengguna->id !== Auth::id())
                                                <form method="POST" action="{{ route('pengguna.toggle-status', $pengguna) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="inline-flex items-center justify-center min-h-[44px] px-3 py-1.5 rounded-control border text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ $pengguna->is_active ? 'border-warning text-warning hover:bg-warning-bg' : 'border-pass text-pass hover:bg-pass-bg' }}">
                                                        {{ $pengguna->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>

                                                <button type="button"
                                                        aria-label="Hapus akun {{ $pengguna->name }}"
                                                        x-data
                                                        @click="$dispatch('open-confirm-delete', { modal: 'confirm-delete-pengguna', action: @js(route('pengguna.destroy', $pengguna)), name: @js($pengguna->name.' ('.$pengguna->email.')') })"
                                                        class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-fail/30 bg-fail-bg text-xs font-medium text-fail hover:bg-fail hover:text-paper transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-mid-gray">
                                        Belum ada data pengguna yang cocok dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="px-4 py-3 border-t border-hairline bg-surface-alt">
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
