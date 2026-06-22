<script setup lang="ts">
import { computed, onMounted, watch } from 'vue';
import PublicEventCard from '@/components/events/PublicEventCard.vue';
import { useEventListing } from '@/composables/useEventListing';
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

/** Titles of already-loaded events for autocomplete */
const loadedTitles = computed<string[]>(() => rows.value.map((e) => e.title));

function refresh() {
    reset(props.filters);
    attachSentinel(props.filters);
}

defineExpose({ total, loadingFilter, loadedTitles, refresh });

onMounted(() => {
    refresh();
});

// Re-fetch whenever the applied filters change. Watching the prop here (rather
// than the parent imperatively calling refresh()) ensures we read the UPDATED
// filters after Vue flushes the prop — an imperative call from the parent ran
// before the prop updated and fetched with stale/empty filters.
watch(() => props.filters, () => refresh(), { deep: true });
</script>

<template>
    <div class="relative">
        <!-- Filter-change overlay: dims stale results while new ones load -->
        <Transition name="ev-overlay">
            <div
                v-if="loadingFilter && hasLoadedOnce"
                class="pointer-events-none absolute inset-0 z-10 rounded-2xl bg-white/60 backdrop-blur-[2px] dark:bg-[#0a0a0a]/60"
                aria-hidden="true"
            />
        </Transition>

        <!-- Skeleton loader — first load only -->
        <div
            v-if="loadingFilter && !hasLoadedOnce"
            class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            aria-label="Loading events"
        >
            <div
                v-for="n in 8"
                :key="n"
                class="animate-pulse rounded-2xl bg-white shadow-ev-card dark:bg-[#171717]"
            >
                <div
                    class="h-44 w-full rounded-t-2xl bg-neutral-200 dark:bg-neutral-700"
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

        <!-- Card grid with staggered entrance -->
        <div
            v-else
            class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <div
                v-for="(event, i) in rows"
                :key="event.id"
                class="ev-card-anim cursor-pointer rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6366f1] focus-visible:ring-offset-2 dark:focus-visible:ring-[#a5b4fc] dark:focus-visible:ring-offset-[#0a0a0a]"
                role="button"
                tabindex="0"
                :aria-label="`View details for ${event.title}`"
                :style="{
                    animationDelay: `${Math.min(i, 12) * 40}ms`,
                    animationFillMode: 'both',
                }"
                @click="emit('selectEvent', event)"
                @keydown.enter.prevent="emit('selectEvent', event)"
                @keydown.space.prevent="emit('selectEvent', event)"
            >
                <PublicEventCard :event="event" />
            </div>

            <!-- Empty state -->
            <div
                v-if="!loading && hasLoadedOnce && rows.length === 0"
                class="col-span-full py-20 text-center text-neutral-400"
            >
                No events found. Try adjusting the filters.
            </div>
        </div>

        <!-- Infinite scroll sentinel -->
        <div ref="sentinel" class="py-4" />

        <!-- Loading-more indicator (infinite scroll, not filter change) -->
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
.ev-card-anim {
    animation: ev-fade-up 0.4s ease both;
}

@keyframes ev-fade-up {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.ev-overlay-enter-active,
.ev-overlay-leave-active {
    transition: opacity 0.18s ease;
}
.ev-overlay-enter-from,
.ev-overlay-leave-to {
    opacity: 0;
}
</style>
