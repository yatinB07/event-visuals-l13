<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, reactive, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import EventFilters from '@/components/events/EventFilters.vue';
import EventImageCarousel from '@/components/events/EventImageCarousel.vue';
import RegisterInterestForm from '@/components/events/RegisterInterestForm.vue';
import { useEventListing } from '@/composables/useEventListing';
import { formatEventTime, formatPrice } from '@/lib/formatEventTime';
import type { EventCard, EventFilters as Filters } from '@/types/event';

const props = defineProps<{
    statuses: string[];
    locations: string[];
}>();

const activeFilters = reactive<Partial<Filters>>({});
const selectedEvent = ref<EventCard | null>(null);

const { rows, total, loading, hasLoadedOnce, sentinel, reset, attachSentinel } =
    useEventListing('/events/visual-data');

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
    <Head title="Events — Card View" />

    <div class="min-h-screen bg-background">
        <!-- Header -->
        <div class="border-b border-border bg-background/95 px-6 py-4 backdrop-blur supports-[backdrop-filter]:bg-background/60">
            <div class="mx-auto max-w-7xl">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight">Events</h1>
                        <p class="text-sm text-muted-foreground">
                            {{ total !== null ? `${total.toLocaleString()} events` : 'Loading…' }}
                        </p>
                    </div>
                </div>
                <EventFilters :statuses="statuses" :locations="locations" @apply="onApplyFilters" />
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-6 py-8">
            <!-- Skeleton loader -->
            <div v-if="loading && !hasLoadedOnce" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <div v-for="n in 8" :key="n" class="animate-pulse rounded-xl border bg-card">
                    <div class="aspect-video rounded-t-xl bg-muted" />
                    <div class="p-4 space-y-2">
                        <div class="h-4 w-3/4 rounded bg-muted" />
                        <div class="h-3 w-1/2 rounded bg-muted" />
                        <div class="h-3 w-full rounded bg-muted" />
                    </div>
                </div>
            </div>

            <!-- Card grid with staggered entrance -->
            <div
                v-else
                class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <article
                    v-for="(event, i) in rows"
                    :key="event.id"
                    class="animate-in fade-in slide-in-from-bottom-4 group cursor-pointer overflow-hidden rounded-xl border bg-card shadow-sm transition-shadow duration-200 hover:shadow-md"
                    :style="{ animationDelay: `${Math.min(i, 12) * 40}ms`, animationFillMode: 'both' }"
                    @click="selectedEvent = event"
                >
                    <EventImageCarousel :images="event.image_urls" :title="event.title" />

                    <div class="flex flex-col gap-2 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="line-clamp-2 text-sm font-semibold leading-snug">{{ event.title }}</h2>
                            <Badge :variant="statusVariant(event.status)" class="shrink-0 text-xs">
                                {{ event.status.replace('_', ' ') }}
                            </Badge>
                        </div>

                        <p class="line-clamp-2 text-xs text-muted-foreground">{{ event.description }}</p>

                        <div class="mt-1 flex flex-col gap-1 text-xs text-muted-foreground">
                            <span class="flex items-center gap-1">
                                <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                                </svg>
                                {{ event.location_label }} · {{ event.venue_name }}
                            </span>
                            <span class="flex items-center gap-1">
                                <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                                {{ formatEventTime(event.starts_at, event.timezone, { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', timeZone: event.timezone }) }}
                            </span>
                        </div>

                        <div class="mt-1 flex items-center justify-between">
                            <span class="text-xs font-medium text-primary">
                                {{ formatPrice(event.min_price, event.currency) }}
                            </span>
                            <span class="capitalize text-xs text-muted-foreground">{{ event.type }}</span>
                        </div>
                    </div>
                </article>

                <div v-if="!loading && hasLoadedOnce && rows.length === 0" class="col-span-full py-20 text-center text-muted-foreground">
                    No events found. Try adjusting the filters.
                </div>
            </div>

            <!-- Infinite scroll sentinel + loader -->
            <div ref="sentinel" class="py-4" />
            <div v-if="loading && hasLoadedOnce" class="flex justify-center py-4">
                <div class="h-6 w-6 animate-spin rounded-full border-2 border-primary border-t-transparent" />
            </div>
        </div>

        <!-- Event detail slide-over -->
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
