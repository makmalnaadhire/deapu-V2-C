<x-app-layout>
    <x-slot name="title">Tambah Pengguna</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="font-bold text-xl text-slate-900 leading-tight">
                Tambah Akun Pengguna
            </h1>
            <a href="{{ route('pengguna.index') }}"
               class="inline-flex items-center px-3 py-2 rounded-md border border-slate-400 bg-white text-sm font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                Kembali ke Daftar
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white border border-slate-200 rounded-lg shadow-sm p-6">
                <x-ringkasan-galat class="mb-5" />
                <form method="POST" action="{{ route('pengguna.store') }}" class="space-y-5" novalidate>
                    @csrf

                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-800">Nama Lengkap</label>
                        <input id="name"
                               name="name"
                               type="text"
                               value="{{ old('name') }}"
                               required
                               @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                               class="mt-1 block w-full rounded-md border-control text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                        @error('name')
                            <p id="name-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-800">Alamat Email</label>
                        <input id="email"
                               name="email"
                               type="email"
                               value="{{ old('email') }}"
                               required
                               @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                               class="mt-1 block w-full rounded-md border-control text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                        @error('email')
                            <p id="email-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-semibold text-slate-800">Peran Akun</label>
                        <select id="role"
                                name="role"
                                required
                                @error('role') aria-invalid="true" aria-describedby="role-error" @enderror
                                class="mt-1 block w-full rounded-md border-control text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="pengelola" @selected(old('role', 'pengelola') === 'pengelola')>Pengelola Portal (Hanya Baca & Simulasi)</option>
                            <option value="peneliti" @selected(old('role') === 'peneliti')>Peneliti (Akses Penuh)</option>
                        </select>
                        @error('role')
                            <p id="role-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-800">Kata Sandi</label>
                        <input id="password"
                               name="password"
                               type="password"
                               required
                               autocomplete="new-password"
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                               class="mt-1 block w-full rounded-md border-control text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                        <p class="mt-1 text-xs text-slate-700">Minimal 8 karakter.</p>
                        @error('password')
                            <p id="password-error" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-800">Konfirmasi Kata Sandi</label>
                        <input id="password_confirmation"
                               name="password_confirmation"
                               type="password"
                               required
                               autocomplete="new-password"
                               class="mt-1 block w-full rounded-md border-control text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                    </div>

                    <div>
                        <input type="hidden" name="is_active" value="0">
                        <label for="is_active" class="inline-flex items-center">
                            <input id="is_active"
                                   name="is_active"
                                   type="checkbox"
                                   value="1"
                                   @checked(old('is_active', true))
                                   class="rounded border-control text-blue-800 shadow-sm focus:ring-blue-700">
                            <span class="ms-2 text-sm font-medium text-slate-800">Akun aktif (dapat masuk ke sistem)</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                        <a href="{{ route('pengguna.index') }}" class="px-4 py-2 rounded-md border border-slate-400 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                            Batal
                        </a>
                        <button type="submit" class="px-4 py-2 rounded-md bg-blue-800 text-sm font-semibold text-white hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                            Simpan Pengguna
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
