<x-guest-layout>
    <h1 class="text-xl font-bold text-slate-900 mb-3">Verifikasi Alamat Email</h1>

    <p class="mb-4 text-sm text-slate-700 leading-relaxed">
        Terima kasih telah mendaftar. Sebelum memulai, silakan verifikasi alamat email Anda dengan mengeklik tautan yang telah kami kirimkan. Jika Anda belum menerima email, kami dapat mengirimkannya kembali.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div role="status" class="mb-4 font-semibold text-sm text-emerald-800">
            Tautan verifikasi baru telah dikirim ke alamat email yang Anda daftarkan.
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    Kirim Ulang Email Verifikasi
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm font-medium text-slate-800 hover:text-slate-950 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
