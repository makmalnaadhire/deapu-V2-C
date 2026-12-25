@props(['active' => false])

@php
    $isActive = (bool) $active;
    $classes = 'flex min-h-[44px] items-center gap-3 rounded-control px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-paper focus-visible:ring-offset-2 focus-visible:ring-offset-nav '.($isActive
        ? 'bg-nav-active font-semibold text-paper'
        : 'text-nav-ink hover:bg-nav-active/60 hover:text-paper');
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($isActive) aria-current="page" @endif>
    {{ $slot }}
</a>
