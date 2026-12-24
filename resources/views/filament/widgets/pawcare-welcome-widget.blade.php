<x-filament-widgets::widget>
    <div class="overflow-hidden rounded-2xl border border-[#DDD4C2] bg-[#F5F0E4] dark:border-white/10">
        <div class="grid grid-cols-1 items-center gap-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.22fr)]">
            <div class="flex flex-col justify-center gap-3.5 px-6 py-5 sm:px-7 sm:py-6">
                <div class="space-y-1.5">
                    <div class="flex items-start gap-2">
                        <h2 class="pawcare-heading text-2xl leading-tight text-[#252622] sm:text-[1.7rem]">
                            {{ $greeting }},<br />
                            <span class="inline-flex items-center gap-1.5">
                                <span>{{ $staffName }}</span>
                                <svg class="h-5 w-5 shrink-0 text-[#4F4D44]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M19.5 12.572 12 20l-7.5-7.428A5 5 0 1 1 12 6.006a5 5 0 1 1 7.5 6.572"/>
                                </svg>
                            </span>
                        </h2>
                        <svg class="mt-1 hidden h-7 w-7 shrink-0 text-[#666F5E] sm:block" viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M5 10L9 5"/>
                            <path d="M11 14L19 10"/>
                            <path d="M13 20L21 19"/>
                        </svg>
                    </div>
                    <p class="text-sm text-[#58554C]">
                        Here's what's happening at your clinic today &middot; {{ $clinicDate }} ({{ $clinicTimezone }})
                    </p>
                </div>

                @if ($canCreateAppointment || $canCreateOwner || $canViewUsers)
                    <div class="flex flex-wrap items-center gap-2.5 pt-0.5">
                        @if ($canCreateAppointment)
                            <a
                                href="{{ $createAppointmentUrl }}"
                                class="inline-flex items-center gap-2 rounded-lg bg-[#53684B] px-3.5 py-2 text-xs font-semibold text-[#FAF6ED] transition hover:bg-[#43563C] sm:text-sm"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="3"/>
                                    <path d="M16 2v4M8 2v4M3 10h18"/>
                                </svg>
                                <span>Book Appointment</span>
                            </a>
                        @endif

                        @if ($canCreateOwner)
                            <a
                                href="{{ $createOwnerUrl }}"
                                class="inline-flex items-center gap-2 rounded-lg border border-[#2C2B27]/25 bg-transparent px-3.5 py-2 text-xs font-semibold text-[#262622] transition hover:bg-[#2C2B27]/5 sm:text-sm"
                            >
                                <svg class="h-4 w-4 shrink-0 text-[#494740]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="8" r="4"/>
                                    <path d="M4 20a8 8 0 0 1 16 0"/>
                                </svg>
                                <span>Register Owner</span>
                            </a>
                        @endif

                        @if ($canViewUsers)
                            <a
                                href="{{ $usersUrl }}"
                                class="inline-flex items-center gap-2 rounded-lg border border-[#2C2B27]/25 bg-transparent px-3.5 py-2 text-xs font-semibold text-[#262622] transition hover:bg-[#2C2B27]/5 sm:text-sm"
                            >
                                <svg class="h-4 w-4 shrink-0 text-[#494740]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                                <span>Manage Staff</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <div class="px-3 pb-3 pt-0 lg:py-2 lg:pe-3 lg:ps-0">
                <img
                    src="{{ asset('images/pawcare/dashboard-banner-final.png') }}"
                    alt="Hand-drawn PawCare veterinary clinic banner in pencil-sketch style featuring a resting kitten, a smiling puppy, soft coral blossoms, sage leaves, and a paw print"
                    class="block h-auto w-full mix-blend-multiply"
                />
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
