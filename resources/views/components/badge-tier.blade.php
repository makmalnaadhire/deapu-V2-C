@props(['tingkatan'])

@php
    $tier = (int) $tingkatan;
    $label = \App\Services\PriorityService::tierLabel($tier);
    $classes = match ($tier) {
        1 => 'bg-red-100 text-red-900 border-red-300',
        2 => 'bg-amber-100 text-amber-950 border-amber-300',
        3 => 'bg-emerald-100 text-emerald-900 border-emerald-300',
        default => 'bg-slate-200 text-slate-900 border-slate-300',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {$classes}"]) }}>
    Tingkatan {{ $tier }} — {{ $label }}
</span>
