<x-guest-layout>
    <h1 class="text-xl font-bold text-slate-900 mb-4">Masuk ke Akun DEAPU</h1>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-800">
                Alamat Email
            </label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   autocomplete="username"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                   class="mt-1 block w-full rounded-md border-slate-400 text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
            @error('email')
                <p id="email-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-4">
            <label for="password" class="block text-sm font-semibold text-slate-800">
                Kata Sandi
            </label>
            <input id="password"
                   name="password"
                   type="password"
                   required
                   autocomplete="current-password"
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                   class="mt-1 block w-full rounded-md border-slate-400 text-slate-900 shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
            @error('password')
                <p id="password-error" class="mt-1.5 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me"
                       type="checkbox"
                       name="remember"
                       class="rounded border-slate-400 text-blue-800 shadow-sm focus:ring-blue-700">
                <span class="ms-2 text-sm text-slate-700">Ingat saya di perangkat ini</span>
            </label>
        </div>

        <div class="flex items-center justify-between mt-6">
            @if (Route::has('password.request'))
                <a class="underline text-sm font-medium text-blue-800 hover:text-blue-950 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif

            <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-800 border border-transparent rounded-md font-semibold text-sm text-white hover:bg-blue-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2 transition">
                Masuk
            </button>
        </div>
    </form>
</x-guest-layout>
