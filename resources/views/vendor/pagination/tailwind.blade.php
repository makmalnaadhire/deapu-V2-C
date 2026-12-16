@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-4">
        <div class="flex justify-between flex-1 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center px-4 py-2 text-sm font-semibold text-slate-600 bg-slate-100 border border-slate-300 cursor-default rounded-md">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-slate-800 bg-white border border-slate-400 rounded-md hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                    Sebelumnya
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex items-center px-4 py-2 ms-3 text-sm font-semibold text-slate-800 bg-white border border-slate-400 rounded-md hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                    Berikutnya
                </a>
            @else
                <span class="inline-flex items-center px-4 py-2 ms-3 text-sm font-semibold text-slate-600 bg-slate-100 border border-slate-300 cursor-default rounded-md">
                    Berikutnya
                </span>
            @endif
        </div>

        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-sm text-slate-700">
                    Menampilkan
                    @if ($paginator->firstItem())
                        <span class="font-semibold text-slate-900">{{ $paginator->firstItem() }}</span>
                        sampai
                        <span class="font-semibold text-slate-900">{{ $paginator->lastItem() }}</span>
                    @else
                        {{ $paginator->count() }}
                    @endif
                    dari
                    <span class="font-semibold text-slate-900">{{ $paginator->total() }}</span>
                    data
                </p>
            </div>

            <div>
                <span class="inline-flex shadow-sm rounded-md">
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="Halaman sebelumnya tidak tersedia" class="inline-flex items-center px-2.5 py-2 text-sm font-semibold text-slate-600 bg-slate-100 border border-slate-300 cursor-default rounded-l-md">
                            &laquo; Sebelumnya
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="inline-flex items-center px-2.5 py-2 text-sm font-semibold text-slate-800 bg-white border border-slate-400 rounded-l-md hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                            &laquo; Sebelumnya
                        </a>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true" class="inline-flex items-center px-3 py-2 -ms-px text-sm font-semibold text-slate-700 bg-white border border-slate-300 cursor-default">
                                {{ $element }}
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page" class="inline-flex items-center px-3.5 py-2 -ms-px text-sm font-bold text-white bg-blue-800 border border-blue-800 cursor-default">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}" class="inline-flex items-center px-3.5 py-2 -ms-px text-sm font-semibold text-slate-800 bg-white border border-slate-400 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="inline-flex items-center px-2.5 py-2 -ms-px text-sm font-semibold text-slate-800 bg-white border border-slate-400 rounded-r-md hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700">
                            Berikutnya &raquo;
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="Halaman berikutnya tidak tersedia" class="inline-flex items-center px-2.5 py-2 -ms-px text-sm font-semibold text-slate-600 bg-slate-100 border border-slate-300 cursor-default rounded-r-md">
                            Berikutnya &raquo;
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
