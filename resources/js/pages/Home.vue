<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import PublicEventCard from '@/components/events/PublicEventCard.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { EventCard } from '@/types/event';

const events = ref<EventCard[]>([]);
const loading = ref(true);
const fetchError = ref(false);

onMounted(async () => {
    try {
        const res = await fetch('/events/visual-data?page=1');

        if (!res.ok) {
            throw new Error('Failed to fetch');
        }

        const data = await res.json();
        events.value = (data.data ?? []).slice(0, 6);
    } catch {
        fetchError.value = true;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <Head title="Event Visuals — Discover exceptional events" />

        <!-- ── Hero ── -->
        <section class="relative overflow-hidden bg-white dark:bg-[#0a0a0a]">
            <!-- Subtle gradient orb -->
            <div
                class="pointer-events-none absolute inset-0 overflow-hidden"
                aria-hidden="true"
            >
                <div
                    class="absolute -top-40 left-1/2 h-[700px] w-[700px] -translate-x-1/2 rounded-full bg-[#6366f1]/8 blur-3xl dark:bg-[#6366f1]/5"
                />
            </div>

            <div
                class="relative mx-auto max-w-screen-xl px-4 pt-20 pb-20 text-center sm:px-6 sm:pt-28 lg:pt-36"
            >
                <span
                    class="mb-6 inline-flex items-center gap-2 rounded-full border border-[#c7d2fe] bg-[#eef2ff] px-3.5 py-1 text-xs font-semibold text-[#4338ca] dark:border-[#3730a3]/50 dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-[#6366f1]" />
                    New events added regularly
                </span>

                <h1
                    class="mx-auto max-w-3xl text-4xl font-bold tracking-tight text-neutral-900 sm:text-5xl lg:text-6xl dark:text-white"
                >
                    Discover events that
                    <span class="text-[#6366f1]"> move you</span>
                </h1>

                <p
                    class="mx-auto mt-6 max-w-xl text-lg text-neutral-500 dark:text-neutral-400"
                >
                    From intimate workshops to global conferences — find,
                    explore and register for the experiences that matter to you.
                </p>

                <div
                    class="mt-10 flex flex-col items-center justify-center gap-3 sm:flex-row"
                >
                    <Link
                        href="/events"
                        class="inline-flex items-center gap-2 rounded-full bg-[#6366f1] px-6 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#4f46e5]"
                    >
                        Browse all events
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
                        href="/about"
                        class="inline-flex items-center rounded-full border border-neutral-200 bg-white px-6 py-3 text-sm font-semibold text-neutral-700 shadow-sm transition-colors hover:border-[#a5b4fc] hover:text-[#6366f1] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 dark:hover:text-[#a5b4fc]"
                    >
                        Learn about us
                    </Link>
                </div>
            </div>
        </section>

        <!-- ── Value props strip ── -->
        <section
            class="border-y border-neutral-100 bg-white dark:border-neutral-800 dark:bg-[#111111]"
        >
            <div class="mx-auto max-w-screen-xl px-4 py-10 sm:px-6">
                <div class="grid grid-cols-1 gap-8 sm:grid-cols-3">
                    <div class="flex items-start gap-4">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#eef2ff] dark:bg-[#312e81]/30"
                        >
                            <svg
                                class="h-5 w-5 text-[#6366f1]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                aria-hidden="true"
                            >
                                <circle cx="11" cy="11" r="8" />
                                <line x1="21" y1="21" x2="16.65" y2="16.65" />
                            </svg>
                        </span>
                        <div>
                            <p
                                class="font-semibold text-neutral-900 dark:text-white"
                            >
                                Effortless discovery
                            </p>
                            <p
                                class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400"
                            >
                                Powerful filters to find exactly the events you
                                want.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#eef2ff] dark:bg-[#312e81]/30"
                        >
                            <svg
                                class="h-5 w-5 text-[#6366f1]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                aria-hidden="true"
                            >
                                <path
                                    d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"
                                />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </span>
                        <div>
                            <p
                                class="font-semibold text-neutral-900 dark:text-white"
                            >
                                Real-time capacity
                            </p>
                            <p
                                class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400"
                            >
                                Live availability so you never miss a seat.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#eef2ff] dark:bg-[#312e81]/30"
                        >
                            <svg
                                class="h-5 w-5 text-[#6366f1]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                aria-hidden="true"
                            >
                                <polyline
                                    points="22 12 18 12 15 21 9 3 6 12 2 12"
                                />
                            </svg>
                        </span>
                        <div>
                            <p
                                class="font-semibold text-neutral-900 dark:text-white"
                            >
                                Premium experience
                            </p>
                            <p
                                class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400"
                            >
                                Clean, fast and beautiful on every device.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Featured Events ── -->
        <section class="mx-auto max-w-screen-xl px-4 py-16 sm:px-6">
            <div class="mb-8 flex items-baseline justify-between gap-4">
                <div>
                    <p
                        class="mb-1 text-xs font-semibold tracking-widest text-neutral-400 uppercase"
                    >
                        Handpicked
                    </p>
                    <h2
                        class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white"
                    >
                        Upcoming events
                    </h2>
                </div>
                <Link
                    href="/events"
                    class="shrink-0 text-sm font-medium text-[#6366f1] transition-colors hover:text-[#4f46e5] dark:text-[#a5b4fc] dark:hover:text-[#818cf8]"
                >
                    View all →
                </Link>
            </div>

            <!-- Skeleton loader -->
            <div
                v-if="loading"
                class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
            >
                <div
                    v-for="n in 6"
                    :key="n"
                    class="animate-pulse overflow-hidden rounded-2xl bg-white shadow-ev-card dark:bg-[#171717]"
                >
                    <div
                        class="h-44 w-full bg-neutral-200 dark:bg-neutral-800"
                    />
                    <div class="space-y-2 p-4">
                        <div
                            class="h-3 w-1/3 rounded-full bg-neutral-200 dark:bg-neutral-700"
                        />
                        <div
                            class="h-4 w-3/4 rounded bg-neutral-200 dark:bg-neutral-700"
                        />
                        <div
                            class="h-3 w-1/2 rounded bg-neutral-200 dark:bg-neutral-700"
                        />
                    </div>
                </div>
            </div>

            <!-- Error state -->
            <div
                v-else-if="fetchError"
                class="rounded-2xl border border-neutral-200 py-16 text-center dark:border-neutral-800"
            >
                <p class="text-neutral-500 dark:text-neutral-400">
                    Could not load events right now.
                    <Link href="/events" class="text-[#6366f1] hover:underline"
                        >Try browsing directly.</Link
                    >
                </p>
            </div>

            <!-- Empty state -->
            <div
                v-else-if="events.length === 0"
                class="rounded-2xl border border-neutral-200 py-16 text-center dark:border-neutral-800"
            >
                <p class="text-neutral-500 dark:text-neutral-400">
                    No upcoming events right now. Check back soon.
                </p>
            </div>

            <!-- Event cards grid -->
            <div
                v-else
                class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
            >
                <PublicEventCard
                    v-for="(event, i) in events"
                    :key="event.id"
                    :event="event"
                    :href="`/events/${event.id}`"
                    :style="{
                        animationDelay: `${i * 50}ms`,
                        animationFillMode: 'both',
                    }"
                />
            </div>

            <div class="mt-10 text-center">
                <Link
                    href="/events"
                    class="inline-flex items-center gap-2 rounded-full border border-[#c7d2fe] bg-[#eef2ff] px-6 py-3 text-sm font-semibold text-[#4338ca] transition-colors hover:bg-[#e0e7ff] dark:border-[#3730a3]/50 dark:bg-[#312e81]/20 dark:text-[#a5b4fc] dark:hover:bg-[#312e81]/40"
                >
                    See all events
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
            </div>
        </section>

        <!-- ── CTA band ── -->
        <section class="bg-[#6366f1] dark:bg-[#312e81]">
            <div class="mx-auto max-w-screen-xl px-4 py-16 text-center sm:px-6">
                <h2
                    class="text-2xl font-bold tracking-tight text-white sm:text-3xl"
                >
                    Ready to find your next great event?
                </h2>
                <p class="mx-auto mt-4 max-w-xl text-[#c7d2fe]">
                    Browse curated events — concerts, conferences, workshops and
                    more. Something for everyone.
                </p>
                <div
                    class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row"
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
                        Get in touch
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
