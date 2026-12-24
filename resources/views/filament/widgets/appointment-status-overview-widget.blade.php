<x-filament-widgets::widget>
    <div class="flex h-full flex-col rounded-2xl border border-stone-200/90 bg-[#FFFDF8] p-5 dark:border-white/8 dark:bg-[#282A26]">
        <div class="flex items-start gap-3 pb-4">
            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-700 dark:bg-white/6 dark:text-[#CFCAC0]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 19V11M12 19V5M19 19V14"/>
                    <path d="M3 19h18"/>
                </svg>
            </div>
            <div>
                <h3 class="pawcare-heading text-base leading-snug text-[#252622] dark:text-[#F4EFE6]">
                    Appointment Status Overview
                </h3>
                <p class="mt-0.5 text-xs text-stone-500 dark:text-[#ABA79D]">
                    {{ $isVeterinarian ? 'Breakdown of appointments assigned to you.' : 'Breakdown across all clinic appointments.' }}
                </p>
            </div>
        </div>

        <div class="my-auto flex flex-col items-center gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative flex h-40 w-40 shrink-0 items-center justify-center">
                <svg
                    viewBox="0 0 160 160"
                    class="h-full w-full -rotate-90"
                    role="img"
                    aria-label="Appointment status donut chart showing {{ $total }} {{ \Illuminate\Support\Str::plural('visit', $total) }}"
                >
                    <circle
                        cx="80"
                        cy="80"
                        r="{{ $radius }}"
                        fill="none"
                        stroke-width="22"
                        class="stroke-stone-200 dark:stroke-[#383A35]"
                    />

                    @if ($total > 0)
                        @foreach ($statuses as $item)
                            @if ($item['count'] > 0)
                                <circle
                                    cx="80"
                                    cy="80"
                                    r="{{ $radius }}"
                                    fill="none"
                                    stroke="{{ $item['color'] }}"
                                    stroke-width="22"
                                    stroke-dasharray="{{ $item['dashArray'] }}"
                                    stroke-dashoffset="{{ $item['dashOffset'] }}"
                                />
                            @endif
                        @endforeach
                    @endif
                </svg>

                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                    <span class="text-2xl font-bold leading-none text-[#252622] tabular-nums dark:text-[#F4EFE6]">
                        {{ $total }}
                    </span>
                    <span class="mt-1 text-xs font-medium text-stone-500 dark:text-[#B8B3A8]">
                        {{ \Illuminate\Support\Str::plural('Visit', $total) }}
                    </span>
                </div>
            </div>

            <div class="w-full min-w-0 flex-1 space-y-2.5">
                @foreach ($statuses as $item)
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                class="h-2.5 w-2.5 shrink-0 rounded-full"
                                style="background-color: {{ $item['color'] }};"
                                aria-hidden="true"
                            ></span>
                            <span class="truncate text-stone-700 dark:text-[#E5E0D6]">
                                {{ $item['label'] }}
                            </span>
                        </div>

                        <div class="flex shrink-0 items-center gap-3 tabular-nums">
                            <span class="font-semibold text-[#252622] dark:text-[#F4EFE6]">
                                {{ $item['count'] }}
                            </span>
                            <span class="w-9 text-end text-xs text-stone-500 dark:text-[#ABA79D]">
                                {{ $item['share'] }}%
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
