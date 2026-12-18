<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-4 py-2 bg-ink text-paper border border-transparent rounded-control text-sm font-medium hover:bg-ink-soft transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
