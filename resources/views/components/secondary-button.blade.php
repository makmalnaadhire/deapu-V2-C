<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center px-4 py-2 bg-canvas text-ink border border-hairline rounded-control text-sm font-medium hover:bg-surface-alt transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
