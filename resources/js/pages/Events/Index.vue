<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, reactive } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useEventListing } from '@/composables/useEventListing';
import { formatEventTime } from '@/lib/formatEventTime';
import type { EventCard, EventFilters } from '@/types/event';

const props = defineProps<{
    filters: { status: string | null; from: string; to?: string | null; location?: string | null };
    statuses: string[];
    locations: string[];
}>();

const form = reactive<EventFilters>({
    status: props.filters.status ?? '',
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    location: props.filters.location ?? '',
});

const { rows, total, loading, hasLoadedOnce, loadedSize, loadedSeconds, sentinel, reset, attachSentinel } =
    useEventListing('/events/data');

const statusVariant = (status: string): 'default' | 'destructive' | 'secondary' | 'outline' => {
    switch (status) {
        case 'published':
            return 'default';
        case 'cancelled':
            return 'destructive';
        case 'sold_out':
            return 'secondary';
        default:
            return 'outline';
    }
};

function applyFilters() {
    reset({ ...form });
    attachSentinel({ ...form });
}

onMounted(() => {
    reset({ ...form });
    attachSentinel({ ...form });
});
</script>

<template>
    <Head title="Events" />

    <div class="flex flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-semibold">Events</h1>
            <p class="text-sm text-muted-foreground">
                {{ total !== null ? `${total.toLocaleString()} total events` : '—' }}
            </p>
        </div>

        <form class="flex flex-wrap items-end gap-3" @submit.prevent="applyFilters">
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="status">Status</label>
                <select id="status" v-model="form.status" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                    <option value="">All</option>
                    <option v-for="s in statuses" :key="s" :value="s">{{ s.replace('_', ' ') }}</option>
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="from">From</label>
                <input id="from" v-model="form.from" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="to">To</label>
                <input id="to" v-model="form.to" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="location">City</label>
                <select id="location" v-model="form.location" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                    <option value="">All cities</option>
                    <option v-for="loc in locations" :key="loc" :value="loc">{{ loc }}</option>
                </select>
            </div>
            <Button type="submit" size="sm">Filter</Button>
        </form>

        <div class="overflow-x-auto rounded-lg border">
            <table class="w-full text-sm">
                <thead class="border-b bg-muted/50 text-left">
                    <tr>
                        <th class="px-3 py-2 font-medium">Title</th>
                        <th class="px-3 py-2 font-medium">Type</th>
                        <th class="px-3 py-2 font-medium">Status</th>
                        <th class="px-3 py-2 font-medium">Location</th>
                        <th class="px-3 py-2 font-medium">Starts</th>
                        <th class="px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="event in rows" :key="event.id" class="border-b last:border-0 hover:bg-muted/30">
                        <td class="max-w-[200px] truncate px-3 py-2 font-medium">{{ event.title }}</td>
                        <td class="px-3 py-2 capitalize">{{ event.type }}</td>
                        <td class="px-3 py-2">
                            <Badge :variant="statusVariant(event.status)">{{ event.status.replace('_', ' ') }}</Badge>
                        </td>
                        <td class="px-3 py-2 text-muted-foreground">{{ event.location_label }}</td>
                        <td class="px-3 py-2 font-mono text-xs">
                            {{ formatEventTime(event.starts_at, event.timezone, { weekday: undefined, year: undefined, timeZoneName: undefined }) }}
                        </td>
                        <td class="px-3 py-2 text-right">
                            <Link :href="`/events/${event.id}`" class="text-primary hover:underline">View</Link>
                        </td>
                    </tr>
                    <tr v-if="!loading && hasLoadedOnce && rows.length === 0">
                        <td colspan="6" class="px-3 py-8 text-center text-muted-foreground">No events found.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div ref="sentinel" />

        <div class="py-2 text-sm text-muted-foreground">
            <span v-if="loading">Loading…</span>
            <span v-else-if="hasLoadedOnce">Loaded {{ loadedSize }} in {{ loadedSeconds }}s</span>
        </div>
    </div>
</template>
