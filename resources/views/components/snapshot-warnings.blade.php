@props([
    'warnings' => [],
    'title' => 'Catatan Snapshot',
    'previewLimit' => 3,
    'ringkas' => false,
])

@php
    $groups = \App\Support\SnapshotWarningFormatter::group($warnings);
    $totalCount = 0;
    foreach ($groups as $g) {
        $totalCount += count($g['items']);
    }
@endphp

@if ($groups !== [])
    {{-- ringkas: tertutup di awal supaya grafik langsung terlihat; jumlah per jenis tetap tampil --}}
    <details @if (! $ringkas) open @endif {{ $attributes->merge(['class' => 'rounded-card border border-warning bg-warning-bg p-4 sm:p-5 text-sm text-ink']) }}>
        <summary class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 rounded-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
            <span class="inline-flex items-center gap-1.5 font-semibold text-warning">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <span>{{ $title }} (<span class="tabular-nums">{{ $totalCount }}</span>)</span>
                <svg class="penanda-buka w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                </svg>
            </span>

            <span class="flex flex-wrap items-center gap-1.5">
                @foreach ($groups as $summaryGroup)
                    <span class="inline-flex items-center gap-1 rounded-control border px-2 py-0.5 text-xs font-medium tabular-nums {{ $summaryGroup['severity'] === 'fail' ? 'border-fail bg-fail-bg text-fail' : 'border-warning bg-paper text-warning' }}">
                        <span>{{ $summaryGroup['label'] }}:</span>
                        <span>{{ count($summaryGroup['items']) }}</span>
                    </span>
                @endforeach
            </span>
        </summary>

        <div class="mt-4 space-y-3">
            @foreach ($groups as $groupIndex => $group)
                @php
                    $itemCount = count($group['items']);
                    $hasOverflow = $itemCount > $previewLimit;
                    $groupPanelId = 'peringatan-grup-'.md5($title.'-'.$group['key'].'-'.$groupIndex);
                @endphp

                <div x-data="{ expanded: false }"
                     class="bg-paper border border-hairline rounded-control p-3.5 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-hairline">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-control border px-2.5 py-0.5 text-xs font-medium {{ $group['severity'] === 'fail' ? 'border-fail bg-fail-bg text-fail' : 'border-warning bg-warning-bg text-warning' }}">
                                @if ($group['severity'] === 'fail')
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                    </svg>
                                @else
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                    </svg>
                                @endif
                                <span>{{ $group['label'] }}</span>
                            </span>
                            <span class="text-xs font-medium text-mid-gray tabular-nums">
                                {{ $itemCount }} catatan
                            </span>
                        </div>

                        @if ($hasOverflow)
                            <button type="button"
                                    @click="expanded = !expanded"
                                    :aria-expanded="expanded.toString()"
                                    aria-controls="{{ $groupPanelId }}"
                                    class="inline-flex min-h-[44px] items-center justify-center px-3 rounded-control border border-hairline bg-canvas text-xs font-medium text-ink hover:bg-surface-alt transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                                <span x-text="expanded ? 'Ringkas daftar' : 'Tampilkan semua ({{ $itemCount }})'">
                                    Tampilkan semua ({{ $itemCount }})
                                </span>
                            </button>
                        @endif
                    </div>

                    <ul id="{{ $groupPanelId }}" class="space-y-1.5 text-ink leading-relaxed">
                        @foreach ($group['items'] as $itemIdx => $item)
                            <li @if ($itemIdx >= $previewLimit) x-show="expanded" x-cloak @endif
                                class="flex items-start gap-2 text-sm">
                                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full {{ $group['severity'] === 'fail' ? 'bg-fail' : 'bg-warning' }}" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm text-ink leading-relaxed break-words">{{ $item['pesan'] }}</p>

                                    @if ($item['detail'] !== [])
                                        <ul class="mt-1 list-disc list-inside space-y-0.5 text-xs text-mid-gray leading-relaxed">
                                            @foreach ($item['detail'] as $detailLine)
                                                <li class="break-words">{{ $detailLine }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </details>
@endif
