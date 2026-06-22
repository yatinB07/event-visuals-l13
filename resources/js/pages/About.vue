<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

const values = [
    {
        icon: 'M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5',
        title: 'Clarity first',
        body: 'Every detail — from pricing to venue — is surfaced up front. No hidden surprises.',
    },
    {
        icon: 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 7a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
        title: 'Community driven',
        body: 'Built around the people who plan, attend, and celebrate extraordinary experiences.',
    },
    {
        icon: 'M22 11.08V12a10 10 0 1 1-5.93-9.14M22 4L12 14.01l-3-3',
        title: 'Relentless quality',
        body: 'We curate and verify every listing so the bar stays consistently high.',
    },
    {
        icon: 'M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM13 2v7h7',
        title: 'Transparent pricing',
        body: "Prices shown up front — including all fees — so you always know what you're paying.",
    },
];
</script>

<template>
    <PublicLayout>
        <Head title="About — Event Visuals" />

        <!-- ── Hero ── -->
        <section class="relative overflow-hidden bg-white dark:bg-[#0a0a0a]">
            <div
                class="pointer-events-none absolute inset-0 overflow-hidden"
                aria-hidden="true"
            >
                <div
                    class="absolute -top-32 left-1/2 h-[600px] w-[600px] -translate-x-1/2 rounded-full bg-[#6366f1]/8 blur-3xl dark:bg-[#6366f1]/5"
                />
            </div>
            <div
                class="relative mx-auto max-w-screen-xl px-4 pt-20 pb-16 text-center sm:px-6 sm:pt-28"
            >
                <span
                    class="mb-6 inline-flex items-center gap-2 rounded-full border border-[#c7d2fe] bg-[#eef2ff] px-3.5 py-1 text-xs font-semibold text-[#4338ca] dark:border-[#3730a3]/50 dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                >
                    Our story
                </span>
                <h1
                    class="mx-auto max-w-2xl text-4xl font-bold tracking-tight text-neutral-900 sm:text-5xl dark:text-white"
                >
                    Events should be
                    <span class="text-[#6366f1]"> effortless to discover</span>
                </h1>
                <p
                    class="mx-auto mt-6 max-w-xl text-lg text-neutral-500 dark:text-neutral-400"
                >
                    We built Event Visuals because finding great events
                    shouldn't feel like work. We believe every experience
                    deserves a beautiful, frictionless home online.
                </p>
            </div>
        </section>

        <!-- ── Mission ── -->
        <section
            class="border-y border-neutral-100 bg-white dark:border-neutral-800 dark:bg-[#111111]"
        >
            <div class="mx-auto max-w-screen-xl px-4 py-16 sm:px-6">
                <div
                    class="grid grid-cols-1 gap-12 lg:grid-cols-2 lg:items-center"
                >
                    <div>
                        <p
                            class="mb-3 text-xs font-semibold tracking-widest text-neutral-400 uppercase"
                        >
                            Our mission
                        </p>
                        <h2
                            class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl dark:text-white"
                        >
                            Connecting people to the experiences they love
                        </h2>
                        <div
                            class="mt-6 space-y-4 leading-relaxed text-neutral-600 dark:text-neutral-400"
                        >
                            <p>
                                Event Visuals started from a simple frustration:
                                event discovery was broken. Listings were
                                buried, prices were hidden, and registration was
                                a maze. We set out to fix all of that.
                            </p>
                            <p>
                                We support events across multiple cities — from
                                intimate gallery openings to sold-out tech
                                conferences. Our platform surfaces the right
                                event to the right person at exactly the right
                                moment.
                            </p>
                            <p>
                                We obsess over details: clear pricing, verified
                                venues, real-time capacity, and a browsing
                                experience so smooth it feels like leafing
                                through a premium magazine.
                            </p>
                        </div>
                    </div>
                    <!-- Decorative visual block -->
                    <div class="relative flex items-center justify-center">
                        <div
                            class="relative h-72 w-full overflow-hidden rounded-2xl bg-gradient-to-br from-[#eef2ff] to-[#c7d2fe] shadow-ev-card dark:from-[#312e81]/30 dark:to-[#1e1b4b]/30"
                        >
                            <div
                                class="absolute inset-0 flex items-center justify-center"
                            >
                                <div class="text-center">
                                    <span
                                        class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-[#6366f1] shadow-ev-panel"
                                    >
                                        <svg
                                            width="32"
                                            height="32"
                                            viewBox="0 0 14 14"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            <rect
                                                x="2"
                                                y="2"
                                                width="7"
                                                height="2"
                                                rx="1"
                                                fill="white"
                                            />
                                            <rect
                                                x="2"
                                                y="6"
                                                width="6"
                                                height="2"
                                                rx="1"
                                                fill="white"
                                            />
                                            <rect
                                                x="2"
                                                y="10"
                                                width="7"
                                                height="2"
                                                rx="1"
                                                fill="white"
                                            />
                                        </svg>
                                    </span>
                                    <p
                                        class="mt-4 text-lg font-bold text-[#4338ca] dark:text-[#a5b4fc]"
                                    >
                                        Event Visuals
                                    </p>
                                    <p
                                        class="mt-1 text-sm text-[#6366f1]/70 dark:text-[#a5b4fc]/60"
                                    >
                                        Event discovery, reimagined
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Values ── -->
        <section
            class="border-t border-neutral-100 bg-white dark:border-neutral-800 dark:bg-[#111111]"
        >
            <div class="mx-auto max-w-screen-xl px-4 py-16 sm:px-6">
                <div class="mb-10 text-center">
                    <p
                        class="mb-2 text-xs font-semibold tracking-widest text-neutral-400 uppercase"
                    >
                        What we stand for
                    </p>
                    <h2
                        class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white"
                    >
                        Our values
                    </h2>
                </div>
                <div
                    class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div
                        v-for="v in values"
                        :key="v.title"
                        class="rounded-2xl border border-neutral-100 bg-neutral-50 p-6 dark:border-neutral-800 dark:bg-[#0a0a0a]"
                    >
                        <span
                            class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-[#eef2ff] dark:bg-[#312e81]/30"
                        >
                            <svg
                                class="h-5 w-5 text-[#6366f1]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path :d="v.icon" />
                            </svg>
                        </span>
                        <h3
                            class="mb-2 font-semibold text-neutral-900 dark:text-white"
                        >
                            {{ v.title }}
                        </h3>
                        <p
                            class="text-sm leading-relaxed text-neutral-500 dark:text-neutral-400"
                        >
                            {{ v.body }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── CTA ── -->
        <section class="mx-auto max-w-screen-xl px-4 py-16 sm:px-6">
            <div
                class="rounded-2xl bg-[#6366f1] p-10 text-center shadow-ev-panel dark:bg-[#312e81]"
            >
                <h2 class="text-2xl font-bold text-white">Ready to explore?</h2>
                <p class="mx-auto mt-3 max-w-sm text-[#c7d2fe]">
                    Browse our full catalogue and find your next great event.
                </p>
                <div
                    class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row"
                >
                    <Link
                        href="/events"
                        class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-[#4f46e5] shadow-sm transition-colors hover:bg-[#eef2ff]"
                    >
                        Browse events
                        <svg
                            width="16"
                            height="16"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.2"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <line x1="5" y1="12" x2="19" y2="12" />
                            <polyline points="12 5 19 12 12 19" />
                        </svg>
                    </Link>
                    <Link
                        href="/contact"
                        class="inline-flex items-center rounded-full border border-[#a5b4fc]/50 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-white/10"
                    >
                        Contact us
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
