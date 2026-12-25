@props(['tingkatan'])

@php
    $tier = (int) $tingkatan;
    $label = \App\Services\PriorityService::tierLabel($tier);
    $classes = match ($tier) {
        1 => 'bg-fail-bg text-fail border-fail',
        2 => 'bg-warning-bg text-warning border-warning',
        3 => 'bg-pass-bg text-pass border-pass',
        default => 'bg-canvas text-ink border-hairline',
    };
@endphp

<span {{ $attributes->merge(['class' => "whitespace-nowrap inline-flex items-center gap-1.5 rounded-control border px-2.5 py-0.5 text-xs font-medium {$classes}"]) }}>
    @if ($tier === 1)
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
        </svg>
    @elseif ($tier === 2)
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
        </svg>
    @elseif ($tier === 3)
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
    @endif
    <span>Tingkatan {{ $tier }}: {{ $label }}</span>
</span>
