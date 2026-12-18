<x-guest-layout>
    <h1 class="text-xl font-semibold tracking-tight text-ink mb-5">Masuk ke Akun DEAPU</h1>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                :value="old('email')"
                placeholder="nama@instansi.go.id / .com"
                required
                autofocus
                autocomplete="username"
                :aria-invalid="$errors->has('email') ? 'true' : null"
                :aria-describedby="$errors->has('email') ? 'email-error' : null"
                class="mt-1.5 block w-full"
            />
            @error('email')
                <p id="email-error" class="mt-1.5 text-sm font-medium text-fail" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Kata Sandi" />
            <x-password-input
                id="password"
                name="password"
                required
                autocomplete="current-password"
                :aria-invalid="$errors->has('password') ? 'true' : null"
                :aria-describedby="$errors->has('password') ? 'password-error' : null"
                class="mt-1.5"
            />
            @error('password')
                <p id="password-error" class="mt-1.5 text-sm font-medium text-fail" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me"
                       type="checkbox"
                       name="remember"
                       class="rounded-control border-control text-ink focus:ring-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                <span class="ms-2 text-sm text-mid-gray">Ingat saya di perangkat ini</span>
            </label>
        </div>

        <div class="flex items-center justify-between gap-4 mt-6 pt-4 border-t border-hairline">
            @if (Route::has('password.request'))
                <a class="underline underline-offset-4 text-sm font-medium text-mid-gray hover:text-ink rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif

            <x-primary-button>
                Masuk
            </x-primary-button>
        </div>
    </form>

    <div class="mt-5 pt-5 border-t border-hairline">
        <p class="text-xs text-mid-gray mb-2.5">
            Ingin mengevaluasi halaman situs secara cepat menggunakan Google PageSpeed Insights?
        </p>
        <a href="{{ route('cek.index') }}"
           class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 bg-canvas text-ink border border-hairline hover:bg-surface-alt rounded-control px-4 py-2.5 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
            <svg class="w-4 h-4 text-mid-gray shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
            </svg>
            <span>Cek Website Tanpa Login</span>
        </a>
    </div>
</x-guest-layout>
