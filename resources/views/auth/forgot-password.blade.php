<x-guest-layout>
    <h1 class="text-2xl font-semibold tracking-tight text-ink mb-3">Lupa Kata Sandi</h1>

    <p class="mb-4 text-sm text-mid-gray leading-relaxed">
        Lupa kata sandi Anda? Masukkan alamat email yang terdaftar dan kami akan mengirimkan tautan pengaturan ulang kata sandi.
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Kirim Tautan Atur Ulang Kata Sandi
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
