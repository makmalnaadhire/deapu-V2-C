@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-4">
        <div class="flex justify-between flex-1 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center px-4 min-h-[44px] text-sm font-semibold text-mid-gray bg-canvas border border-hairline cursor-default rounded-control justify-center">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center px-4 text-sm font-semibold text-ink bg-paper border border-control rounded-control hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                    Sebelumnya
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center px-4 ms-3 text-sm font-semibold text-ink bg-paper border border-control rounded-control hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                    Berikutnya
                </a>
            @else
                <span class="inline-flex items-center px-4 min-h-[44px] ms-3 text-sm font-semibold text-mid-gray bg-canvas border border-hairline cursor-default rounded-control justify-center">
                    Berikutnya
                </span>
            @endif
        </div>

        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-sm text-mid-gray">
                    Menampilkan
                    @if ($paginator->firstItem())
                        <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>
                        sampai
                        <span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
                    @else
                        {{ $paginator->count() }}
                    @endif
                    dari
                    <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
                    data
                </p>
            </div>

            <div>
                <span class="inline-flex rounded-control">
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="Halaman sebelumnya tidak tersedia" class="inline-flex items-center px-2.5 min-h-[44px] text-sm font-semibold text-mid-gray bg-canvas border border-hairline cursor-default rounded-l-md justify-center">
                            &laquo; Sebelumnya
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="inline-flex items-center px-2.5 min-h-[44px] text-sm font-semibold text-ink bg-paper border border-control rounded-l-md hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand justify-center">
                            &laquo; Sebelumnya
                        </a>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true" class="inline-flex items-center px-3 min-h-[44px] -ms-px text-sm font-semibold text-mid-gray bg-paper border border-hairline cursor-default justify-center">
                                {{ $element }}
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page" class="inline-flex items-center px-3.5 min-h-[44px] -ms-px text-sm font-semibold text-paper bg-brand border border-brand cursor-default justify-center">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}" class="inline-flex items-center px-3.5 min-h-[44px] -ms-px text-sm font-semibold text-ink bg-paper border border-control hover:bg-canvas focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand justify-center">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="inline-flex items-center px-2.5 min-h-[44px] -ms-px text-sm font-semibold text-ink bg-paper border border-control rounded-r-md hover:bg-surface-alt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand justify-center">
                            Berikutnya &raquo;
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="Halaman berikutnya tidak tersedia" class="inline-flex items-center px-2.5 min-h-[44px] -ms-px text-sm font-semibold text-mid-gray bg-canvas border border-hairline cursor-default rounded-r-md justify-center">
                            Berikutnya &raquo;
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
