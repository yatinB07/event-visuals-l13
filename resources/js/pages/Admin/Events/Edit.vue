<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import EventForm from '@/components/admin/EventForm.vue';
import type { EventImage } from '@/components/admin/EventForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import admin from '@/routes/admin';

interface RawImage {
    id: number;
    path: string;
    sort_order: number;
}

interface EventModel {
    id: string;
    type: string;
    status: string;
    latitude: number | string;
    longitude: number | string;
    location_label: string | null;
    timezone: string;
    created_time: number;
    payload: {
        name: string;
        description: string;
        venue?: { name?: string; capacity?: number | null };
        pricing?: { min_price?: number | null; currency?: string };
        schedule?: { ends_at?: number | null };
        tags?: string[];
    };
    images?: RawImage[];
}

const props = defineProps<{
    event: EventModel;
    statuses: string[];
    types: string[];
}>();

/** Convert unix timestamp -> datetime-local string (YYYY-MM-DDTHH:mm) */
function unixToDatetimeLocal(ts: number | null | undefined): string {
    if (!ts) {
        return '';
    }

    const d = new Date(ts * 1000);
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

const form = useForm({
    title: props.event.payload?.name ?? '',
    description: props.event.payload?.description ?? '',
    venue_name: props.event.payload?.venue?.name ?? '',
    type: props.event.type ?? '',
    status: props.event.status ?? '',
    starts_at: unixToDatetimeLocal(props.event.created_time),
    ends_at: unixToDatetimeLocal(
        props.event.payload?.schedule?.ends_at ?? null,
    ),
    capacity: String(props.event.payload?.venue?.capacity ?? ''),
    min_price: String(props.event.payload?.pricing?.min_price ?? ''),
    currency: props.event.payload?.pricing?.currency ?? 'USD',
    latitude: String(props.event.latitude ?? ''),
    longitude: String(props.event.longitude ?? ''),
    tags: [...(props.event.payload?.tags ?? [])] as string[],
});

/** Transform raw image path -> absolute URL for the image manager */
const mappedImages = computed<EventImage[]>(() =>
    (props.event.images ?? []).map((img) => ({
        id: img.id,
        url: `/storage/${img.path}`,
        sort_order: img.sort_order,
    })),
);

function submit(): void {
    form.put(admin.events.update.url(props.event.id));
}

// Keep form in sync if server sends back a fresh event (unlikely but defensive)
watch(
    () => props.event,
    (ev) => {
        form.defaults({
            title: ev.payload?.name ?? '',
            description: ev.payload?.description ?? '',
            venue_name: ev.payload?.venue?.name ?? '',
            type: ev.type ?? '',
            status: ev.status ?? '',
            starts_at: unixToDatetimeLocal(ev.created_time),
            ends_at: unixToDatetimeLocal(ev.payload?.schedule?.ends_at ?? null),
            capacity: String(ev.payload?.venue?.capacity ?? ''),
            min_price: String(ev.payload?.pricing?.min_price ?? ''),
            currency: ev.payload?.pricing?.currency ?? 'USD',
            latitude: String(ev.latitude ?? ''),
            longitude: String(ev.longitude ?? ''),
            tags: [...(ev.payload?.tags ?? [])],
        });
    },
);
</script>

<template>
    <AppLayout
        :breadcrumbs="[
            { title: 'Events', href: admin.events.index.url() },
            {
                title: event.payload?.name ?? 'Edit Event',
                href: admin.events.edit.url(event.id),
            },
        ]"
    >
        <div class="flex flex-col gap-6 px-4 py-6 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-white"
                    >
                        Edit Event
                    </h1>
                    <p
                        class="mt-1 text-sm text-neutral-500 dark:text-neutral-400"
                    >
                        {{ event.payload?.name }}
                    </p>
                </div>
                <Link
                    :href="admin.events.index.url()"
                    class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-600 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800"
                >
                    Cancel
                </Link>
            </div>

            <!-- Form (includes image manager in edit mode) -->
            <EventForm
                :form="form"
                :statuses="statuses"
                :types="types"
                mode="edit"
                :event-id="event.id"
                :images="mappedImages"
                @submit="submit"
            />

            <!-- Submit bar -->
            <div class="flex items-center justify-end gap-3 pb-4">
                <Link
                    :href="admin.events.index.url()"
                    class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-600 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800"
                >
                    Cancel
                </Link>
                <button
                    type="button"
                    :disabled="form.processing"
                    class="rounded-lg bg-[#6366f1] px-5 py-2 text-sm font-medium text-white transition hover:bg-[#4f46e5] disabled:opacity-60 dark:bg-[#818cf8] dark:hover:bg-[#6366f1]"
                    @click="submit"
                >
                    <span v-if="form.processing">Saving…</span>
                    <span v-else>Save Changes</span>
                </button>
            </div>
        </div>
    </AppLayout>
</template>
