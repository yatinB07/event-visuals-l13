<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import EventDetailPanel from '@/components/events/EventDetailPanel.vue';
import EventFilters from '@/components/events/EventFilters.vue';
import GridView from '@/components/events/GridView.vue';
import MapView from '@/components/events/MapView.vue';
import TimelineView from '@/components/events/TimelineView.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { EventCard, EventFilters as Filters } from '@/types/event';

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<{
    locations: string[];
    types: string[];
    map?: {
        tile_url: string;
        attribution: string;
        max_markers: number;
    };
}>();

// ─── View switcher ────────────────────────────────────────────────────────────
type ViewMode = 'grid' | 'timeline' | 'map';

function readViewFromUrl(): ViewMode {
    if (typeof window === 'undefined') {
        return 'grid';
    }

    const p = new URLSearchParams(window.location.search).get('view');

    if (p === 'timeline' || p === 'map' || p === 'grid') {
        return p;
    }

    return (localStorage.getItem('ev-view') as ViewMode | null) ?? 'grid';
}

const activeView = ref<ViewMode>(readViewFromUrl());

watch(activeView, (v) => {
    localStorage.setItem('ev-view', v);

    // Persist in URL query without full navigation
    const url = new URL(window.location.href);
    url.searchParams.set('view', v);
    window.history.replaceState({}, '', url.toString());
});

const views: { key: ViewMode; label: string; ariaLabel: string }[] = [
    { key: 'grid', label: 'Grid', ariaLabel: 'Switch to grid view' },
    {
        key: 'timeline',
        label: 'Timeline',
        ariaLabel: 'Switch to timeline view',
    },
    { key: 'map', label: 'Map', ariaLabel: 'Switch to map view' },
];

// ─── Filters ──────────────────────────────────────────────────────────────────
const activeFilters = ref<Partial<Filters>>({});

function onApplyFilters(filters: Omit<Filters, 'status'>) {
    // search/type/location/date are all applied server-side via the listing
    // endpoints (see useEventListing + EventListingQuery).
    activeFilters.value = { ...filters };
}

// Filters passed down to view components (search is client-side in grid/timeline)
const viewFilters = computed<Partial<Filters>>(() => activeFilters.value);

// ─── Child view refs ──────────────────────────────────────────────────────────
const gridRef = ref<InstanceType<typeof GridView> | null>(null);
const timelineRef = ref<InstanceType<typeof TimelineView> | null>(null);
const mapRef = ref<InstanceType<typeof MapView> | null>(null);

// Each view (Grid/Timeline/Map) watches `:filters` itself and refetches when it
// changes, and runs an initial fetch on mount (views remount on switch via the
// out-in transition). We deliberately do NOT imperatively call refresh() from
// here: a parent watcher fires before the child's prop has flushed, so it would
// refetch with stale/empty filters (this previously broke location/type/date
// filtering in the UI).

// ─── Total count ──────────────────────────────────────────────────────────────
const total = computed<number | null>(() => {
    if (activeView.value === 'grid') {
        return gridRef.value?.total ?? null;
    }

    if (activeView.value === 'timeline') {
        return timelineRef.value?.total ?? null;
    }

    return null;
});

// ─── Loading state for filter bar ─────────────────────────────────────────────
// True while the active view is fetching a filter-change (not infinite scroll)
const filterLoading = computed<boolean>(() => {
    if (activeView.value === 'grid') {
        return gridRef.value?.loadingFilter ?? false;
    }

    if (activeView.value === 'timeline') {
        return timelineRef.value?.loadingFilter ?? false;
    }

    return false;
});

// ─── Autocomplete titles ──────────────────────────────────────────────────────
// Titles of events already loaded in the current view, passed to EventFilters
const suggestionTitles = computed<string[]>(() => {
    if (activeView.value === 'grid') {
        return gridRef.value?.loadedTitles ?? [];
    }

    if (activeView.value === 'timeline') {
        return timelineRef.value?.loadedTitles ?? [];
    }

    return [];
});

// ─── Top loading bar ──────────────────────────────────────────────────────────
// Show a subtle indeterminate bar at the very top of the content area
const showTopBar = computed(() => filterLoading.value);

// ─── Detail slide-over ────────────────────────────────────────────────────────
const selectedEvent = ref<EventCard | null>(null);

// For map: fetch the EventCard for a single event from the dedicated card endpoint.
// Falls back to navigating to the full detail page if the endpoint returns 404.
async function openEventById(id: string) {
    try {
        const res = await fetch(`/events/${id}/card`, {
            headers: { Accept: 'application/json' },
        });

        if (res.status === 404) {
            // Non-public event — navigate to the detail page (will show 404 there too).
            window.location.href = `/events/${id}`;

            return;
        }

        if (!res.ok) {
            return;
        }

        const card = (await res.json()) as EventCard;
        selectedEvent.value = card;
    } catch {
        // Network error — silent; user can still navigate via the popup "View page" link
    }
}
</script>

<template>
    <PublicLayout>
        <Head title="Events" />

        <div class="mx-auto max-w-screen-xl px-4 py-8 sm:px-6">
            <!-- Top loading bar for filter-change fetches -->
            <Transition name="ev-topbar">
                <div
                    v-if="showTopBar"
                    class="pointer-events-none fixed top-0 left-0 right-0 z-[900] h-0.5 overflow-hidden"
                    aria-hidden="true"
                >
                    <div
                        class="ev-topbar-inner h-full bg-[#6366f1]"
                    />
                </div>
            </Transition>

            <!-- Page header -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1
                        class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white"
                    >
                        Events
                    </h1>
                    <p class="mt-0.5 text-sm text-neutral-400">
                        <span v-if="total !== null">
                            {{ total.toLocaleString() }}
                            event{{ total !== 1 ? 's' : '' }}
                        </span>
                        <span v-else-if="activeView !== 'map'">Loading…</span>
                    </p>
                </div>

                <!-- View switcher pill -->
                <div
                    class="flex items-center rounded-full border border-neutral-200 bg-white p-1 shadow-sm dark:border-neutral-700 dark:bg-[#171717]"
                    role="group"
                    aria-label="View mode"
                >
                    <button
                        v-for="v in views"
                        :key="v.key"
                        type="button"
                        :aria-label="v.ariaLabel"
                        :aria-pressed="activeView === v.key"
                        class="flex items-center gap-1.5 rounded-full px-4 py-1.5 text-sm font-medium transition-all duration-200"
                        :class="
                            activeView === v.key
                                ? 'bg-[#6366f1] text-white shadow-sm'
                                : 'text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white'
                        "
                        @click="activeView = v.key"
                    >
                        <!-- Grid icon -->
                        <svg
                            v-if="v.key === 'grid'"
                            class="h-3.5 w-3.5"
                            viewBox="0 0 16 16"
                            fill="currentColor"
                            aria-hidden="true"
                        >
                            <rect x="1" y="1" width="6" height="6" rx="1" />
                            <rect x="9" y="1" width="6" height="6" rx="1" />
                            <rect x="1" y="9" width="6" height="6" rx="1" />
                            <rect x="9" y="9" width="6" height="6" rx="1" />
                        </svg>
                        <!-- Timeline icon -->
                        <svg
                            v-else-if="v.key === 'timeline'"
                            class="h-3.5 w-3.5"
                            viewBox="0 0 16 16"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >
                            <line x1="4" y1="4" x2="14" y2="4" />
                            <circle
                                cx="2"
                                cy="4"
                                r="1.2"
                                fill="currentColor"
                                stroke="none"
                            />
                            <line x1="4" y1="8" x2="14" y2="8" />
                            <circle
                                cx="2"
                                cy="8"
                                r="1.2"
                                fill="currentColor"
                                stroke="none"
                            />
                            <line x1="4" y1="12" x2="14" y2="12" />
                            <circle
                                cx="2"
                                cy="12"
                                r="1.2"
                                fill="currentColor"
                                stroke="none"
                            />
                        </svg>
                        <!-- Map icon -->
                        <svg
                            v-else-if="v.key === 'map'"
                            class="h-3.5 w-3.5"
                            viewBox="0 0 16 16"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >
                            <path
                                d="M8 1.5A3.5 3.5 0 0 1 11.5 5c0 2.8-3.5 7-3.5 7S4.5 7.8 4.5 5A3.5 3.5 0 0 1 8 1.5z"
                            />
                            <circle
                                cx="8"
                                cy="5"
                                r="1.2"
                                fill="currentColor"
                                stroke="none"
                            />
                        </svg>
                        {{ v.label }}
                    </button>
                </div>
            </div>

            <!-- Filter bar -->
            <div class="mb-8">
                <EventFilters
                    :locations="props.locations"
                    :types="props.types"
                    :loading="filterLoading"
                    :suggestion-titles="suggestionTitles"
                    @apply="onApplyFilters"
                />
            </div>

            <!-- View panels with transition -->
            <Transition name="view-fade" mode="out-in">
                <!-- Grid view -->
                <div v-if="activeView === 'grid'" key="grid">
                    <GridView
                        ref="gridRef"
                        :filters="viewFilters"
                        @select-event="selectedEvent = $event"
                    />
                </div>

                <!-- Timeline view -->
                <div v-else-if="activeView === 'timeline'" key="timeline">
                    <TimelineView
                        ref="timelineRef"
                        :filters="viewFilters"
                        @select-event="selectedEvent = $event"
                    />
                </div>

                <!-- Map view -->
                <div v-else-if="activeView === 'map'" key="map">
                    <MapView
                        ref="mapRef"
                        :filters="viewFilters"
                        :tile-url="props.map?.tile_url"
                        :attribution="props.map?.attribution"
                        @open-event="openEventById"
                    />
                </div>
            </Transition>
        </div>

        <!-- ── Event detail slide-over ── -->
        <Transition name="slide">
            <EventDetailPanel
                v-if="selectedEvent"
                :event="selectedEvent"
                @close="selectedEvent = null"
            />
        </Transition>

        <!-- Backdrop -->
        <Transition name="fade">
            <div
                v-if="selectedEvent"
                class="fixed inset-0 z-40 bg-black/40 backdrop-blur-sm"
                @click="selectedEvent = null"
            />
        </Transition>
    </PublicLayout>
</template>

<style scoped>
/* Indeterminate top bar */
.ev-topbar-inner {
    width: 40%;
    border-radius: 9999px;
    animation: ev-topbar-slide 1.4s ease-in-out infinite;
}

@keyframes ev-topbar-slide {
    0% {
        transform: translateX(-100%);
        width: 40%;
    }
    50% {
        width: 60%;
    }
    100% {
        transform: translateX(260%);
        width: 40%;
    }
}

.ev-topbar-enter-active,
.ev-topbar-leave-active {
    transition: opacity 0.2s ease;
}
.ev-topbar-enter-from,
.ev-topbar-leave-to {
    opacity: 0;
}

/* View switcher fade */
.view-fade-enter-active,
.view-fade-leave-active {
    transition: opacity 0.18s ease;
}
.view-fade-enter-from,
.view-fade-leave-to {
    opacity: 0;
}

.slide-enter-active,
.slide-leave-active {
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.slide-enter-from,
.slide-leave-to {
    transform: translateX(100%);
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
