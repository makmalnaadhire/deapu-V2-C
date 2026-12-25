@props([
    'targets' => [],
    'fallback' => null,
    'title' => 'Periksa kembali isian berikut',
])

{{-- Ringkasan galat validasi: difokus saat halaman dimuat, setiap pesan menautkan ke kolomnya (WCAG 3.3.1, 3.3.3, 2.4.3). --}}
@if ($errors->any())
    <div id="ringkasan-galat"
         tabindex="-1"
         aria-labelledby="ringkasan-galat-judul"
         x-data
         x-init="$nextTick(() => $el.focus())"
         {{ $attributes->merge(['class' => 'rounded-card border border-fail bg-fail-bg p-4 text-sm text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2']) }}>
        <h2 id="ringkasan-galat-judul" class="flex items-center gap-2 text-sm font-semibold text-fail">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <span>{{ $title }} ({{ count($errors->all()) }} galat)</span>
        </h2>
        <ul class="mt-2 space-y-1.5">
            @foreach ($errors->getMessages() as $key => $messages)
                @foreach ($messages as $message)
                    <li>
                        <a href="#{{ $targets[$key] ?? $fallback ?? str_replace('.', '-', $key) }}"
                           class="text-brand underline underline-offset-4 hover:text-brand-strong rounded-control hover:text-fail focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                            {{ $message }}
                        </a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
