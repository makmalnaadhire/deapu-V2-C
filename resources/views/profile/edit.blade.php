@php
    $user = auth()->user();
    $namaBersih = trim(preg_replace('/\[[^\]]*\]/', '', $user->name)) ?: $user->name;
    $inisial = collect(preg_split('/\s+/', $namaBersih))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');
    $isPeneliti = $user->isPeneliti();
    $labelPeran = $isPeneliti ? 'Peneliti' : 'Pengelola';
    $aksesPeran = $isPeneliti
        ? 'Akses penuh: kelola data, impor, verifikasi, statistik, snapshot, dan manajemen pengguna.'
        : 'Akses baca: dasbor, peringkat, simulasi bobot, rincian situs, laporan, dan metodologi.';
@endphp

<x-app-layout>
    <x-slot name="title">Profil Saya</x-slot>

    <x-slot name="header">
        <h1 class="text-xl font-semibold tracking-tight text-ink">
            Profil Saya
        </h1>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Kartu identitas akun --}}
            <section aria-labelledby="judul-identitas" class="lg:col-span-4 lg:sticky lg:top-6 bg-paper border border-hairline rounded-card p-5 sm:p-6">
                <div class="flex items-center gap-4">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-ink text-xl font-semibold text-paper" aria-hidden="true">
                        {{ $inisial }}
                    </div>
                    <div class="min-w-0">
                        <h2 id="judul-identitas" class="text-lg font-semibold tracking-tight text-ink break-words">{{ $user->name }}</h2>
                        <p class="text-sm text-mid-gray break-all">{{ $user->email }}</p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="inline-flex items-center rounded-control border border-hairline bg-canvas px-2.5 py-0.5 text-xs font-medium text-ink">
                        {{ $labelPeran }}
                    </span>
                    @if ($user->is_active)
                        <span class="inline-flex items-center gap-1.5 rounded-control bg-pass-bg px-2.5 py-0.5 text-xs font-medium text-pass">
                            <span class="h-1.5 w-1.5 rounded-full bg-pass" aria-hidden="true"></span>
                            Akun Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-control bg-fail-bg px-2.5 py-0.5 text-xs font-medium text-fail">
                            <span class="h-1.5 w-1.5 rounded-full bg-fail" aria-hidden="true"></span>
                            Akun Nonaktif
                        </span>
                    @endif
                </div>

                <dl class="mt-5 space-y-4 border-t border-hairline pt-5 text-sm">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-mid-gray">Hak Akses</dt>
                        <dd class="mt-1 text-ink leading-relaxed">{{ $aksesPeran }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-mid-gray">Verifikasi Email</dt>
                        <dd class="mt-1 text-ink">{{ $user->email_verified_at ? 'Sudah diverifikasi' : 'Belum diverifikasi' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-mid-gray">Terdaftar Sejak</dt>
                        <dd class="mt-1 text-ink tabular-nums">{{ $user->created_at?->locale('id')->translatedFormat('j F Y') ?? '-' }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Pengaturan akun --}}
            <div class="lg:col-span-8 space-y-6">
                <div class="bg-paper border border-hairline rounded-card p-5 sm:p-6">
                    <div class="max-w-xl">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <div class="bg-paper border border-hairline rounded-card p-5 sm:p-6">
                    <div class="max-w-xl">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>

                <div class="bg-paper border border-hairline border-l-4 border-l-fail rounded-card p-5 sm:p-6">
                    <div class="max-w-xl">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
