<section aria-labelledby="judul-perbarui-sandi">
    <header>
        <h2 id="judul-perbarui-sandi" class="text-lg font-semibold tracking-tight text-ink">
            Perbarui Kata Sandi
        </h2>

        <p class="mt-1 text-sm text-mid-gray">
            Pastikan akun Anda menggunakan kata sandi yang panjang dan kuat agar tetap aman.
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" value="Kata Sandi Saat Ini" />
            <x-password-input id="update_password_current_password" name="current_password" class="mt-1" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" value="Kata Sandi Baru" />
            <x-password-input id="update_password_password" name="password" class="mt-1" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" value="Konfirmasi Kata Sandi Baru" />
            <x-password-input id="update_password_password_confirmation" name="password_confirmation" class="mt-1" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Simpan Kata Sandi</x-primary-button>

            @if (session('status') === 'password-updated')
                <p role="status"
                   x-data="{ show: true }"
                   x-show="show"
                   x-transition
                   x-init="setTimeout(() => show = false, 2000)"
                   class="text-sm font-semibold text-pass">Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
