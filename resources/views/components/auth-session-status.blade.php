@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-control border border-pass bg-pass-bg px-3 py-2 text-sm font-medium text-pass']) }} role="status">
        {{ $status }}
    </div>
@endif
