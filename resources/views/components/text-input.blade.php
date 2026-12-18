@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'bg-paper text-ink placeholder:text-mid-gray border border-hairline rounded-control px-3 py-2 text-sm focus:border-ink focus:ring-1 focus:ring-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:bg-canvas disabled:text-mid-gray']) }}>
