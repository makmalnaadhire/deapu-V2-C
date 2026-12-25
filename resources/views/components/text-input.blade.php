@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'inline-flex items-center justify-center min-h-[44px] bg-paper text-ink placeholder:text-mid-gray border border-control rounded-control px-3 py-2 text-sm focus:border-brand focus:ring-1 focus:ring-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 disabled:bg-canvas disabled:text-mid-gray']) }}>
