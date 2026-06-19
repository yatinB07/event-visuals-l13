<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, reactive, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import EventFilters from '@/components/events/EventFilters.vue';
import EventImageCarousel from '@/components/events/EventImageCarousel.vue';
import RegisterInterestForm from '@/components/events/RegisterInterestForm.vue';
import { useEventListing } from '@/composables/useEventListing';
import { formatEventMonth, formatEventTime, formatPrice } from '@/lib/formatEventTime';
import type { EventCard, EventFilters as Filters } from '@/types/event';

const props = defineProps<{
    statuses: string[];
    locations: string[];
}>();

const activeFilters = reactive<Partial<Filters>>({});
const selectedEvent = ref<EventCard | null>(null);

const { rows, total, loading, hasLoadedOnce, sentinel, reset, attachSentinel } =
    useEventListing('/events/visual-data');

// Group events by month
const groupedByMonth = computed(() => {
    const groups = new Map<string, EventCard[]>();
    for (const event of rows.value) {
        const month = formatEventMonth(event.starts_at);
        if (!groups.has(month)) groups.set(month, []);
        groups.get(month)!.push(event);
    }
    return groups;
});

const statusVariant = (status: string): 'default' | 'destructive' | 'secondary' | 'outline' => {
    switch (status) {
        case 'published': return 'default';
        case 'cancelled': return 'destructive';
        case 'sold_out': return 'secondary';
        default: return 'outline';
    }
};

function onApplyFilters(filters: Filters) {
    Object.assign(activeFilters, filters);
    reset(filters);
    attachSentinel(filters);
}

onMounted(() => {
    reset({});
    attachSentinel({});
});
</script>

<template>
    <Head title="Events — Timeline" />

    <div class="min-h-screen bg-background">
        <!-- Header -->
        <div class="border-b border-border bg-background/95 px-6 py-4 backdrop-blur supports-[backdrop-filter]:bg-background/60">
            <div class="mx-auto max-w-4xl">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight">Event Timeline</h1>
                        <p class="text-sm text-muted-foreground">
                            {{ total !== null ? `${total.toLocaleString()} events` : 'Loading…' }}
                        </p>
                    </div>
                </div>
                <EventFilters :statuses="statuses" :locations="locations" @apply="onApplyFilters" />
            </div>
        </div>

        <div class="mx-auto max-w-4xl px-6 py-8">
            <!-- Skeleton -->
            <div v-if="loading && !hasLoadedOnce" class="space-y-8">
                <div v-for="n in 3" :key="n" class="animate-pulse">
                    <div class="mb-4 h-5 w-32 rounded bg-muted" />
                    <div class="space-y-3 border-l-2 border-muted pl-6">
                        <div v-for="m in 3" :key="m" class="flex gap-4">
                            <div class="h-16 w-24 shrink-0 rounded bg-muted" />
                            <div class="flex-1 space-y-2">
                                <div class="h-4 w-3/4 rounded bg-muted" />
                                <div class="h-3 w-1/2 rounded bg-muted" />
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
                    <div class="mb-4 flex items-center gap-3">
                        <h2 class="text-base font-bold">{{ month }}</h2>
                        <span class="text-xs text-muted-foreground">({{ events.length }})</span>
                        <div class="flex-1 border-t" />
                    </div>

                    <!-- Event rows -->
                    <div class="relative border-l-2 border-border pl-6 space-y-4">
                        <article
                            v-for="event in events"
                            :key="event.id"
                            class="group relative cursor-pointer rounded-xl border bg-card p-4 shadow-sm transition-all duration-150 hover:shadow-md hover:border-primary/40"
                            @click="selectedEvent = event"
                        >
                            <!-- Timeline dot -->
                            <span
                                class="absolute -left-[1.45rem] top-5 h-3 w-3 rounded-full border-2 border-background transition-colors"
                                :class="event.status === 'published' ? 'bg-primary' : 'bg-muted-foreground'"
                            />

                            <div class="flex gap-4">
                                <!-- Thumbnail -->
                                <div
                                    v-if="event.image_urls.length"
                                    class="h-20 w-28 shrink-0 overflow-hidden rounded-lg bg-muted"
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
                                    class="flex h-20 w-28 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground"
                                >
                                    <svg class="h-6 w-6 opacity-40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>
                                    </svg>
                                </div>

                                <!-- Info -->
                                <div class="flex min-w-0 flex-1 flex-col gap-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="line-clamp-1 font-semibold">{{ event.title }}</h3>
                                        <Badge :variant="statusVariant(event.status)" class="shrink-0 text-xs">
                                            {{ event.status.replace('_', ' ') }}
                                        </Badge>
                                    </div>

                                    <p class="line-clamp-1 text-xs text-muted-foreground">{{ event.description }}</p>

                                    <div class="mt-auto flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                                        <span class="flex items-center gap-1">
                                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                                            </svg>
                                            {{ formatEventTime(event.starts_at, event.timezone, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', timeZone: event.timezone }) }}
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                                            </svg>
                                            {{ event.location_label }}
                                        </span>
                                        <span class="font-medium text-primary">{{ formatPrice(event.min_price, event.currency) }}</span>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <div v-if="!loading && hasLoadedOnce && rows.length === 0" class="py-20 text-center text-muted-foreground">
                    No events found. Try adjusting the filters.
                </div>
            </div>

            <div ref="sentinel" class="py-4" />
            <div v-if="loading && hasLoadedOnce" class="flex justify-center py-4">
                <div class="h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" />
            </div>
        </div>

        <!-- Event detail panel -->
        <Transition name="slide">
            <div
                v-if="selectedEvent"
                class="fixed inset-y-0 right-0 z-50 flex w-full max-w-lg flex-col overflow-y-auto bg-background shadow-2xl"
            >
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <h2 class="font-semibold">Event Details</h2>
                    <button class="rounded-md p-1 hover:bg-muted" aria-label="Close" @click="selectedEvent = null">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <EventImageCarousel :images="selectedEvent.image_urls" :title="selectedEvent.title" />

                <div class="flex flex-col gap-4 p-5">
                    <div>
                        <div class="mb-1 flex items-center gap-2">
                            <Badge :variant="statusVariant(selectedEvent.status)">
                                {{ selectedEvent.status.replace('_', ' ') }}
                            </Badge>
                            <span class="text-xs capitalize text-muted-foreground">{{ selectedEvent.type }}</span>
                        </div>
                        <h3 class="text-lg font-bold">{{ selectedEvent.title }}</h3>
                        <p class="mt-1 text-sm text-muted-foreground">{{ selectedEvent.description }}</p>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <dt class="text-xs text-muted-foreground">Location</dt>
                            <dd class="font-medium">{{ selectedEvent.location_label }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Venue</dt>
                            <dd class="font-medium">{{ selectedEvent.venue_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Starts</dt>
                            <dd class="font-medium">{{ formatEventTime(selectedEvent.starts_at, selectedEvent.timezone) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Price</dt>
                            <dd class="font-medium">{{ formatPrice(selectedEvent.min_price, selectedEvent.currency) }}</dd>
                        </div>
                        <div v-if="selectedEvent.capacity">
                            <dt class="text-xs text-muted-foreground">Capacity</dt>
                            <dd class="font-medium">{{ selectedEvent.capacity.toLocaleString() }}</dd>
                        </div>
                    </dl>

                    <div v-if="selectedEvent.tags.length" class="flex flex-wrap gap-1">
                        <span
                            v-for="tag in selectedEvent.tags"
                            :key="tag"
                            class="rounded-full bg-secondary px-2 py-0.5 text-xs text-secondary-foreground"
                        >{{ tag }}</span>
                    </div>

                    <RegisterInterestForm :event-id="selectedEvent.id" />
                </div>
            </div>
        </Transition>

        <Transition name="fade">
            <div
                v-if="selectedEvent"
                class="fixed inset-0 z-40 bg-black/40 backdrop-blur-sm"
                @click="selectedEvent = null"
            />
        </Transition>
    </div>
</template>

<style scoped>
.slide-enter-active,
.slide-leave-active {
    transition: transform 0.3s ease;
}
.slide-enter-from,
.slide-leave-to {
    transform: translateX(100%);
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
