<x-filament-widgets::widget>
    @php
        $accentStyles = [
            'sage' => [
                'icon' => 'bg-[#738A6A]/20 text-[#485E40] dark:bg-[#738A6A]/30 dark:text-[#D2E2CA]',
                'blob' => '#849A7B',
            ],
            'rose' => [
                'icon' => 'bg-[#A98680]/22 text-[#734C46] dark:bg-[#A98680]/30 dark:text-[#E5CBC6]',
                'blob' => '#A98680',
            ],
            'slate' => [
                'icon' => 'bg-[#6D8799]/22 text-[#3A5669] dark:bg-[#6D8799]/30 dark:text-[#C5D9E6]',
                'blob' => '#6D8799',
            ],
            'ochre' => [
                'icon' => 'bg-[#A6925C]/24 text-[#6B5723] dark:bg-[#A6925C]/30 dark:text-[#E8D7A7]',
                'blob' => '#A6925C',
            ],
        ];
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            @php($style = $accentStyles[$card['accent']])
            <a
                href="{{ $card['url'] }}"
                class="group relative flex items-center gap-4 overflow-hidden rounded-2xl border border-stone-200/90 bg-[#FFFDF8] p-4 transition hover:border-stone-300 sm:p-5 dark:border-white/8 dark:bg-[#282A26] dark:hover:border-white/15"
            >
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $style['icon'] }}">
                    @if ($card['icon'] === 'paw' || $card['icon'] === 'pet')
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <ellipse cx="6.5" cy="10.2" rx="1.8" ry="2.4" transform="rotate(-18 6.5 10.2)"/>
                            <ellipse cx="10.2" cy="7.2" rx="1.8" ry="2.5" transform="rotate(-6 10.2 7.2)"/>
                            <ellipse cx="14.2" cy="7.3" rx="1.8" ry="2.5" transform="rotate(8 14.2 7.3)"/>
                            <ellipse cx="17.6" cy="10.5" rx="1.7" ry="2.3" transform="rotate(20 17.6 10.5)"/>
                            <path d="M12 11.4c-2.8 0-4.9 2.3-4.7 4.6.2 1.7 1.7 2.6 3.2 2.4.7-.1 1.1-.3 1.5-.3s.8.2 1.5.3c1.5.2 3-.7 3.2-2.4.2-2.3-1.9-4.6-4.7-4.6Z"/>
                        </svg>
                    @elseif ($card['icon'] === 'calendar')
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="17" rx="3"/>
                            <path d="M16 2v4M8 2v4M3 10h18"/>
                            <path d="M8 14h.01M12 14h.01M16 14h.01"/>
                        </svg>
                    @else
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>
                    @endif
                </div>

                <div class="relative z-10 min-w-0">
                    <p class="truncate text-xs font-semibold text-stone-600 dark:text-[#CFCAC0]">
                        {{ $card['label'] }}
                    </p>
                    <p class="mt-0.5 text-3xl font-bold leading-tight tracking-tight text-[#252622] tabular-nums dark:text-[#F6F2EA]">
                        {{ $card['value'] }}
                    </p>
                    <p class="mt-0.5 truncate text-xs text-stone-500 dark:text-[#A9A59B]">
                        {{ $card['description'] }}
                    </p>
                </div>

                <svg
                    class="pointer-events-none absolute -bottom-1 -end-1 h-12 w-16 opacity-25 dark:opacity-30"
                    viewBox="0 0 64 48"
                    fill="none"
                    aria-hidden="true"
                >
                    <path d="M14 48C16 37 26 32 36 36C44 39 48 42 52 48H14Z" fill="{{ $style['blob'] }}"/>
                    <path d="M40 48C42 33 52 24 64 25V48H40Z" fill="{{ $style['blob'] }}" opacity="0.65"/>
                </svg>
            </a>
        @endforeach
    </div>
</x-filament-widgets::widget>
