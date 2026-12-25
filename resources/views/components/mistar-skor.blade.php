@props([
    'nilai' => null,
    'ambang' => false,
    'status' => null,
])

{{-- Mistar 0 sampai 100: tanda khas DEAPU sebagai alat ukur. Hiasan visual saja (aria-hidden),
     jadi angka dan statusnya wajib tertulis di dekatnya.
     ambang = tampilkan zona Kritis, Perlu Perbaikan, dan Baik milik Google Lighthouse. --}}
@php
    $posisi = $nilai === null ? null : max(0.0, min(100.0, (float) $nilai));
    $warna = ['pass' => 'text-pass', 'warning' => 'text-warning', 'fail' => 'text-fail'][$status] ?? 'text-brand';
@endphp

<div {{ $attributes->merge(['class' => 'select-none']) }} aria-hidden="true">
    <svg viewBox="0 0 200 22" class="block w-full overflow-visible" fill="none">
        @if ($ambang)
            <path d="M0 9H99" stroke="var(--color-fail)" stroke-width="3" />
            <path d="M101 9H179" stroke="var(--color-warning)" stroke-width="3" />
            <path d="M181 9H200" stroke="var(--color-pass)" stroke-width="3" />
        @else
            <path d="M0 9H200" stroke="var(--color-hairline)" stroke-width="3" />
            @if ($posisi !== null)
                <path d="M0 9H{{ $posisi * 2 }}" stroke="currentColor" class="{{ $warna }}" stroke-width="3" />
            @endif
        @endif
        @for ($i = 0; $i <= 20; $i++)
            <path d="M{{ $i * 10 }} 13v{{ $i % 10 === 0 ? 8 : ($i % 2 === 0 ? 5 : 3) }}" stroke="var(--color-control-border)" stroke-width="0.8" />
        @endfor
        @if ($posisi !== null)
            <path d="M{{ $posisi * 2 }} 8l-4-7h8z" fill="currentColor" class="{{ $warna }}" />
        @endif
    </svg>
</div>
