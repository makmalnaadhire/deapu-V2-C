<x-app-layout>
    <x-slot name="title">Ubah Pengguna</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold text-ink tracking-tight leading-tight">
                Ubah Akun Pengguna
            </h1>
            <a href="{{ route('pengguna.index') }}"
               class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap shrink-0 px-3 rounded-control border border-control bg-paper text-sm font-semibold text-ink hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                Kembali ke Daftar
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-paper border border-hairline rounded-card p-6">
                <x-ringkasan-galat class="mb-5" />
                <form method="POST" action="{{ route('pengguna.update', $user) }}" class="space-y-5" novalidate>
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-sm font-semibold text-ink">Nama Lengkap</label>
                        <input id="name"
                               name="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                               type="text"
                               value="{{ old('name', $user->name) }}"
                               required
                               @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                               class="mt-1 block w-full rounded border-control text-ink focus:border-brand focus:ring-2 focus:ring-brand">
                        @error('name')
                            <p id="name-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-ink">Alamat Email</label>
                        <input id="email"
                               name="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                               type="email"
                               value="{{ old('email', $user->email) }}"
                               required
                               @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                               class="mt-1 block w-full rounded border-control text-ink focus:border-brand focus:ring-2 focus:ring-brand">
                        @error('email')
                            <p id="email-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-semibold text-ink">Peran Akun</label>
                        <select id="role"
                                name="role"
                                required
                                @error('role') aria-invalid="true" aria-describedby="role-error" @enderror
                                class="mt-1 block w-full rounded border-control text-ink focus:border-brand focus:ring-2 focus:ring-brand">
                            <option value="pengelola" @selected(old('role', $user->role) === 'pengelola')>Pengelola Portal (Hanya Baca & Simulasi)</option>
                            <option value="peneliti" @selected(old('role', $user->role) === 'peneliti')>Peneliti (Akses Penuh)</option>
                        </select>
                        @error('role')
                            <p id="role-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-ink">Kata Sandi Baru (Opsional)</label>
                        <x-password-input
                            id="password"
                            name="password"
                            autocomplete="new-password"
                            :aria-invalid="$errors->has('password') ? 'true' : null"
                            :aria-describedby="$errors->has('password') ? 'password-error' : null"
                            class="mt-1"
                        />
                        <p class="mt-1 text-xs text-mid-gray">Kosongkan jika tidak ingin mengganti kata sandi.</p>
                        @error('password')
                            <p id="password-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-ink">Konfirmasi Kata Sandi Baru</label>
                        <x-password-input
                            id="password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                            class="mt-1"
                        />
                    </div>

                    <div>
                        <input type="hidden" name="is_active" value="0">
                        <label for="is_active" class="inline-flex items-center">
                            <input id="is_active"
                                   name="is_active" @error('is_active') aria-invalid="true" aria-describedby="is_active-error" @enderror
                                   type="checkbox"
                                   value="1"
                                   @checked(old('is_active', $user->is_active))
                                   class="rounded border-control text-brand focus:ring-brand">
                            <span class="ms-2 text-sm font-medium text-ink">Akun aktif (dapat masuk ke sistem)</span>
                        </label>
                        @error('is_active')
                            <p id="is_active-error" class="mt-1 text-sm font-medium text-fail">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-hairline">
                        <a href="{{ route('pengguna.index') }}" class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-control border border-control bg-paper px-4 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            Batal
                        </a>
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center px-4 rounded-control bg-brand text-sm font-semibold text-paper hover:bg-brand-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            Perbarui Pengguna
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
