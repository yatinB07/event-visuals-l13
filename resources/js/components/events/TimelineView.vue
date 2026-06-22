<script setup lang="ts">
import { computed, onMounted, watch } from 'vue';
import AvailabilityBadge from '@/components/events/AvailabilityBadge.vue';
import { useEventListing } from '@/composables/useEventListing';
import {
    formatEventMonth,
    formatEventTime,
    formatPrice,
} from '@/lib/formatEventTime';
import type { EventCard, EventFilters } from '@/types/event';

const props = defineProps<{
    filters: Partial<EventFilters>;
}>();

const emit = defineEmits<{
    selectEvent: [event: EventCard];
}>();

const {
    rows,
    total,
    loading,
    loadingFilter,
    hasLoadedOnce,
    sentinel,
    reset,
    attachSentinel,
} = useEventListing('/events/visual-data');

const groupedByMonth = computed(() => {
    const groups = new Map<string, EventCard[]>();

    for (const event of rows.value) {
        const month = formatEventMonth(event.starts_at);

        if (!groups.has(month)) {
            groups.set(month, []);
        }

        groups.get(month)!.push(event);
    }

    return groups;
});

/** Titles of already-loaded events for autocomplete */
const loadedTitles = computed<string[]>(() => rows.value.map((e) => e.title));

function timelineDotClass(availability: string): string {
    if (availability === 'sold_out') {
        return 'bg-rose-500';
    }

    if (availability === 'filling_fast') {
        return 'bg-amber-500';
    }

    return 'bg-[#6366f1]';
}

function refresh() {
    reset(props.filters);
    attachSentinel(props.filters);
}

defineExpose({ total, loadingFilter, loadedTitles, refresh });

onMounted(() => {
    refresh();
});

// Re-fetch whenever the applied filters change (read the updated prop after the
// parent flushes, rather than via a stale imperative refresh call).
watch(() => props.filters, () => refresh(), { deep: true });
</script>

<template>
    <div class="relative">
        <!-- Filter-change overlay -->
        <Transition name="ev-overlay">
            <div
                v-if="loadingFilter && hasLoadedOnce"
                class="pointer-events-none absolute inset-0 z-10 rounded-2xl bg-white/60 backdrop-blur-[2px] dark:bg-[#0a0a0a]/60"
                aria-hidden="true"
            />
        </Transition>

        <!-- Skeleton loader — first load only -->
        <div v-if="loadingFilter && !hasLoadedOnce" class="space-y-10">
            <div v-for="n in 3" :key="n" class="animate-pulse">
                <div class="mb-5 flex items-center gap-3">
                    <div
                        class="h-5 w-32 rounded-full bg-neutral-200 dark:bg-neutral-700"
                    />
                    <div
                        class="h-px flex-1 bg-neutral-200 dark:bg-neutral-700"
                    />
                </div>
                <div
                    class="space-y-3 border-l-2 border-neutral-200 pl-6 dark:border-neutral-800"
                >
                    <div
                        v-for="m in 3"
                        :key="m"
                        class="flex gap-4 rounded-2xl bg-white p-4 shadow-ev-card dark:bg-[#171717]"
                    >
                        <div
                            class="h-20 w-28 shrink-0 rounded-xl bg-neutral-200 dark:bg-neutral-700"
                        />
                        <div class="flex-1 space-y-2">
                            <div
                                class="h-4 w-3/4 rounded bg-neutral-200 dark:bg-neutral-700"
                            />
                            <div
                                class="h-3 w-1/2 rounded bg-neutral-200 dark:bg-neutral-700"
                            />
                            <div
                                class="h-3 w-1/3 rounded bg-neutral-200 dark:bg-neutral-700"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Timeline grouped by month -->
        <div v-else class="space-y-10">
            <section
                v-for="[month, events] in groupedByMonth"
                :key="month"
                class="animate-in fade-in slide-in-from-bottom-2"
            >
                <!-- Month header -->
                <div class="mb-5 flex items-center gap-3">
                    <h2
                        class="text-xs font-semibold tracking-[.1em] text-neutral-400 uppercase"
                    >
                        {{ month }}
                    </h2>
                    <span
                        class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-[#eef2ff] px-1.5 text-[10px] font-semibold text-[#4f46e5] dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                    >
                        {{ events.length }}
                    </span>
                    <div
                        class="h-px flex-1 bg-neutral-200 dark:bg-neutral-800"
                    />
                </div>

                <!-- Event rows connected by timeline rail -->
                <div
                    class="relative space-y-3 border-l-2 border-neutral-200 pl-6 dark:border-neutral-800"
                >
                    <article
                        v-for="event in events"
                        :key="event.id"
                        class="ev-card group relative cursor-pointer rounded-2xl border border-transparent bg-white p-4 shadow-ev-card hover:border-[#c7d2fe]/50 hover:shadow-ev-card-hov focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6366f1] focus-visible:ring-offset-2 dark:bg-[#171717] dark:hover:border-[#3730a3]/50 dark:focus-visible:ring-[#a5b4fc] dark:focus-visible:ring-offset-[#0a0a0a]"
                        role="button"
                        tabindex="0"
                        :aria-label="`View details for ${event.title}`"
                        @click="emit('selectEvent', event)"
                        @keydown.enter.prevent="emit('selectEvent', event)"
                        @keydown.space.prevent="emit('selectEvent', event)"
                    >
                        <!-- Timeline dot -->
                        <span
                            class="absolute top-5 -left-[1.45rem] h-3 w-3 rounded-full border-2 border-neutral-50 transition-colors dark:border-[#0a0a0a]"
                            :class="timelineDotClass(event.availability)"
                        />

                        <div class="flex gap-4">
                            <!-- Thumbnail -->
                            <div
                                v-if="event.image_urls.length"
                                class="h-20 w-28 shrink-0 overflow-hidden rounded-xl bg-neutral-100 dark:bg-neutral-800"
                            >
                                <img
                                    :src="event.image_urls[0]"
                                    :alt="event.title"
                                    class="h-full w-full object-cover"
                                    loading="lazy"
                                />
                            </div>
                            <div
                                v-else
                                class="flex h-20 w-28 shrink-0 items-center justify-center rounded-xl bg-neutral-100 text-neutral-300 dark:bg-neutral-800 dark:text-neutral-600"
                            >
                                <svg
                                    class="h-6 w-6 opacity-40"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    aria-hidden="true"
                                >
                                    <rect
                                        x="3"
                                        y="3"
                                        width="18"
                                        height="18"
                                        rx="2"
                                    />
                                    <circle cx="8.5" cy="8.5" r="1.5" />
                                    <polyline points="21 15 16 10 5 21" />
                                </svg>
                            </div>

                            <!-- Info -->
                            <div class="flex min-w-0 flex-1 flex-col gap-1">
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <h3
                                        class="line-clamp-1 text-sm font-semibold text-neutral-900 dark:text-white"
                                    >
                                        {{ event.title }}
                                    </h3>
                                    <!-- Type pill + availability badge -->
                                    <div
                                        class="flex shrink-0 items-center gap-1"
                                    >
                                        <AvailabilityBadge
                                            v-if="
                                                event.availability !==
                                                'available'
                                            "
                                            :availability="event.availability"
                                        />
                                        <span
                                            v-if="event.type"
                                            class="rounded-full bg-[#eef2ff] px-2 py-0.5 text-[10px] font-semibold text-[#4338ca] capitalize dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                                        >
                                            {{ event.type }}
                                        </span>
                                    </div>
                                </div>

                                <p
                                    class="line-clamp-1 text-xs text-neutral-500 dark:text-neutral-400"
                                >
                                    {{ event.description }}
                                </p>

                                <div
                                    class="mt-auto flex flex-wrap items-center gap-3 text-xs text-neutral-400"
                                >
                                    <span class="flex items-center gap-1">
                                        <svg
                                            class="h-3 w-3 shrink-0"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            aria-hidden="true"
                                        >
                                            <rect
                                                x="3"
                                                y="4"
                                                width="18"
                                                height="18"
                                                rx="2"
                                            />
                                            <line
                                                x1="16"
                                                y1="2"
                                                x2="16"
                                                y2="6"
                                            />
                                            <line x1="8" y1="2" x2="8" y2="6" />
                                            <line
                                                x1="3"
                                                y1="10"
                                                x2="21"
                                                y2="10"
                                            />
                                        </svg>
                                        {{
                                            formatEventTime(
                                                event.starts_at,
                                                event.timezone,
                                                {
                                                    month: 'short',
                                                    day: 'numeric',
                                                    hour: 'numeric',
                                                    minute: '2-digit',
                                                    timeZone: event.timezone,
                                                },
                                            )
                                        }}
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg
                                            class="h-3 w-3 shrink-0"
                                            viewBox="0 0 16 16"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.7"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M8 1.5A4.5 4.5 0 0 1 12.5 6c0 3.5-4.5 8-4.5 8S3.5 9.5 3.5 6A4.5 4.5 0 0 1 8 1.5z"
                                            />
                                            <circle cx="8" cy="6" r="1.5" />
                                        </svg>
                                        {{ event.location_label }}
                                    </span>
                                    <span
                                        class="font-semibold text-[#4f46e5] dark:text-[#a5b4fc]"
                                    >
                                        {{
                                            formatPrice(
                                                event.min_price,
                                                event.currency,
                                            )
                                        }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Empty state -->
            <div
                v-if="!loading && hasLoadedOnce && rows.length === 0"
                class="py-20 text-center text-neutral-400"
            >
                No events found. Try adjusting the filters.
            </div>
        </div>

        <!-- Infinite scroll sentinel -->
        <div ref="sentinel" class="py-4" />

        <!-- Loading-more indicator (infinite scroll only) -->
        <div
            v-if="loading && !loadingFilter && hasLoadedOnce"
            class="flex justify-center py-4"
            aria-live="polite"
        >
            <div
                class="h-6 w-6 animate-spin rounded-full border-2 border-[#6366f1] border-t-transparent"
                role="status"
                aria-label="Loading more events"
            />
        </div>
    </div>
</template>

<style scoped>
.ev-overlay-enter-active,
.ev-overlay-leave-active {
    transition: opacity 0.18s ease;
}
.ev-overlay-enter-from,
.ev-overlay-leave-to {
    opacity: 0;
}
</style>
