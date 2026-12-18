@props(['active' => false])

@php
    $isActive = (bool) $active;
    $classes = $isActive
        ? 'flex items-center gap-2.5 px-2.5 py-2 text-sm font-medium text-ink bg-paper border border-hairline rounded-control transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2'
        : 'flex items-center gap-2.5 px-2.5 py-2 text-sm font-normal text-mid-gray border border-transparent hover:bg-canvas hover:text-ink rounded-control transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($isActive) aria-current="page" @endif>
    {{ $slot }}
</a>
