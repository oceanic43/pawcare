<x-filament-widgets::widget>
    <div class="flex h-full flex-col rounded-2xl border border-stone-200/90 bg-[#FFFDF8] p-5 dark:border-white/8 dark:bg-[#282A26]">
        <div class="flex flex-wrap items-start justify-between gap-3 pb-4">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-700 dark:bg-white/6 dark:text-[#CFCAC0]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="17" rx="3"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                </div>
                <div>
                    <h3 class="pawcare-heading text-base leading-snug text-[#252622] dark:text-[#F4EFE6]">
                        {{ $heading }}
                    </h3>
                    <p class="mt-0.5 text-xs text-stone-500 dark:text-[#ABA79D]">
                        {{ $description }}
                    </p>
                </div>
            </div>

            <a
                href="{{ $viewAllUrl }}"
                class="inline-flex items-center gap-1 rounded-full border border-stone-300/80 bg-stone-50 px-3 py-1 text-xs font-semibold text-stone-700 transition hover:bg-stone-100 dark:border-white/12 dark:bg-white/6 dark:text-[#E5E0D6] dark:hover:bg-white/10"
            >
                <span>View All</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        @if ($appointments === [])
            <div class="flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-stone-200 px-4 py-8 text-center dark:border-white/10">
                <p class="pawcare-heading text-sm text-stone-700 dark:text-[#E5E0D6]">
                    No appointments scheduled yet
                </p>
                <p class="mt-1 text-xs text-stone-500 dark:text-[#ABA79D]">
                    Booked clinic visits will appear here once scheduled.
                </p>
            </div>
        @else
            <div class="divide-y divide-stone-200/80 border-t border-stone-200/80 dark:divide-white/8 dark:border-white/8">
                @foreach ($appointments as $item)
                    @php($tag = $item['url'] ? 'a' : 'div')
                    <{{ $tag }}
                        @if ($item['url']) href="{{ $item['url'] }}" @endif
                        class="flex flex-col gap-2 py-3 transition sm:flex-row sm:items-center sm:justify-between sm:gap-4 {{ $item['url'] ? 'hover:bg-stone-100/70 dark:hover:bg-white/[0.03] -mx-2 rounded-lg px-2' : '' }}"
                    >
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <svg class="h-4 w-4 shrink-0 text-[#868277] dark:text-[#CFCAC0]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <ellipse cx="6.5" cy="10.2" rx="1.8" ry="2.4" transform="rotate(-18 6.5 10.2)"/>
                                <ellipse cx="10.2" cy="7.2" rx="1.8" ry="2.5" transform="rotate(-6 10.2 7.2)"/>
                                <ellipse cx="14.2" cy="7.3" rx="1.8" ry="2.5" transform="rotate(8 14.2 7.3)"/>
                                <ellipse cx="17.6" cy="10.5" rx="1.7" ry="2.3" transform="rotate(20 17.6 10.5)"/>
                                <path d="M12 11.4c-2.8 0-4.9 2.3-4.7 4.6.2 1.7 1.7 2.6 3.2 2.4.7-.1 1.1-.3 1.5-.3s.8.2 1.5.3c1.5.2 3-.7 3.2-2.4.2-2.3-1.9-4.6-4.7-4.6Z"/>
                            </svg>

                            <div class="grid min-w-0 flex-1 grid-cols-1 gap-0.5 sm:grid-cols-[minmax(5.5rem,0.75fr)_minmax(0,1fr)] sm:items-center sm:gap-3">
                                <span class="truncate text-sm font-semibold text-[#252622] dark:text-[#F4EFE6]">
                                    {{ $item['petName'] }}
                                </span>
                                <span class="truncate text-sm text-stone-600 dark:text-[#C4BFB4]">
                                    {{ $item['service'] }}
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
                            <span class="inline-flex items-center gap-1.5 text-xs text-stone-600 tabular-nums dark:text-[#B8B3A8]">
                                <svg class="h-3.5 w-3.5 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="17" rx="3"/>
                                    <path d="M16 2v4M8 2v4M3 10h18"/>
                                </svg>
                                <span>{{ $item['scheduledDisplay'] }}</span>
                            </span>

                            <span class="inline-flex min-w-[5.25rem] items-center justify-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item['badgeClasses'] }}">
                                {{ $item['statusLabel'] }}
                            </span>
                        </div>
                    </{{ $tag }}>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
