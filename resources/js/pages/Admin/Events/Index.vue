<script setup lang="ts">
import { router, Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatEventTime } from '@/lib/formatEventTime';
import admin from '@/routes/admin';

interface EventPayload {
    name: string;
    description?: string;
    venue?: { name?: string; capacity?: number | null };
    pricing?: { min_price?: number | null; currency?: string };
    schedule?: { ends_at?: number | null };
    tags?: string[];
}

interface EventRow {
    id: string;
    type: string;
    status: string;
    latitude: number;
    longitude: number;
    location_label: string | null;
    timezone: string;
    created_time: number;
    payload: EventPayload;
}

interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Paginator {
    data: EventRow[];
    links: PaginatorLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
}

const props = defineProps<{
    events: Paginator;
    filters: { status: string | null; search: string | null };
    statuses: string[];
}>();

// Flash message
const page = usePage<{ flash?: { message?: string } }>();
const flashMessage = computed(() => page.props.flash?.message ?? null);
const showFlash = ref(!!flashMessage.value);

watch(flashMessage, (msg) => {
    if (msg) {
        showFlash.value = true;
        setTimeout(() => {
            showFlash.value = false;
        }, 4000);
    }
});

// Filters
const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? '');

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

function applyFilters(): void {
    router.get(
        admin.events.index.url(),
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

watch(search, () => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(applyFilters, 300);
});

watch(statusFilter, applyFilters);

// Delete confirm
const deletingId = ref<string | null>(null);

function confirmDelete(id: string): void {
    deletingId.value = id;
}

function cancelDelete(): void {
    deletingId.value = null;
}

function doDelete(): void {
    if (!deletingId.value) {
        return;
    }

    const id = deletingId.value;
    deletingId.value = null;

    router.delete(admin.events.destroy.url(id), {
        preserveScroll: true,
    });
}

// Type pill color
const typeColors: Record<string, string> = {
    concert:
        'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300',
    conference:
        'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
    workshop:
        'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
    festival:
        'bg-pink-100 text-pink-700 dark:bg-pink-900/40 dark:text-pink-300',
    networking:
        'bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300',
    sports: 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
    meetup: 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
    exhibition:
        'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
};

function typeClass(type: string): string {
    return (
        typeColors[type] ??
        'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300'
    );
}

// Status badge color
const statusColors: Record<string, string> = {
    published:
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
    sold_out:
        'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
    draft: 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400',
    cancelled:
        'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
};

function statusClass(status: string): string {
    return (
        statusColors[status] ??
        'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400'
    );
}

function capitalize(s: string): string {
    return s.replace('_', ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

/** Decode HTML entities in pagination labels (e.g. &laquo; -> «) */
function decodeLabel(label: string): string {
    const txt = document.createElement('textarea');
    txt.innerHTML = label;

    return txt.value;
}
</script>

<template>
    <AppLayout
        :breadcrumbs="[{ title: 'Events', href: admin.events.index.url() }]"
    >
        <div class="flex flex-col gap-6 px-4 py-6 sm:px-6 lg:px-8">
            <!-- Flash -->
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="-translate-y-1 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="-translate-y-1 opacity-0"
            >
                <div
                    v-if="showFlash && flashMessage"
                    class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-800/50 dark:bg-emerald-900/20 dark:text-emerald-300"
                >
                    <svg
                        class="h-4 w-4 shrink-0"
                        viewBox="0 0 20 20"
                        fill="currentColor"
                    >
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    {{ flashMessage }}
                </div>
            </Transition>

            <!-- Page heading + New event button -->
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-white"
                    >
                        Events
                    </h1>
                    <p
                        class="mt-1 text-sm text-neutral-500 dark:text-neutral-400"
                    >
                        {{ events.total.toLocaleString() }} events total
                    </p>
                </div>
                <Link
                    :href="admin.events.create.url()"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#6366f1] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#4f46e5] dark:bg-[#818cf8] dark:hover:bg-[#6366f1]"
                >
                    <svg
                        class="h-4 w-4"
                        viewBox="0 0 20 20"
                        fill="currentColor"
                    >
                        <path
                            fill-rule="evenodd"
                            d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    New Event
                </Link>
            </div>

            <!-- Toolbar: search + status filter -->
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="relative max-w-xs flex-1">
                    <svg
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                        viewBox="0 0 20 20"
                        fill="currentColor"
                    >
                        <path
                            fill-rule="evenodd"
                            d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search events…"
                        class="w-full rounded-lg border border-neutral-300 bg-white py-2 pr-3 pl-9 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    class="rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                >
                    <option value="">All Statuses</option>
                    <option v-for="s in statuses" :key="s" :value="s">
                        {{ capitalize(s) }}
                    </option>
                </select>
            </div>

            <!-- Table -->
            <div
                class="overflow-hidden rounded-2xl border border-neutral-200/70 bg-white dark:border-neutral-800/60 dark:bg-neutral-900"
                style="box-shadow: var(--shadow-ev-card)"
            >
                <div class="overflow-x-auto">
                    <table
                        class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-800"
                    >
                        <thead>
                            <tr class="bg-neutral-50 dark:bg-neutral-800/50">
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-neutral-500 uppercase dark:text-neutral-400"
                                >
                                    Title
                                </th>
                                <th
                                    class="hidden px-4 py-3 text-left text-xs font-semibold tracking-wide text-neutral-500 uppercase sm:table-cell dark:text-neutral-400"
                                >
                                    Type
                                </th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-neutral-500 uppercase dark:text-neutral-400"
                                >
                                    Status
                                </th>
                                <th
                                    class="hidden px-4 py-3 text-left text-xs font-semibold tracking-wide text-neutral-500 uppercase lg:table-cell dark:text-neutral-400"
                                >
                                    Date
                                </th>
                                <th
                                    class="hidden px-4 py-3 text-left text-xs font-semibold tracking-wide text-neutral-500 uppercase md:table-cell dark:text-neutral-400"
                                >
                                    Location
                                </th>
                                <th
                                    class="px-4 py-3 text-right text-xs font-semibold tracking-wide text-neutral-500 uppercase dark:text-neutral-400"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-neutral-100 dark:divide-neutral-800"
                        >
                            <tr
                                v-for="event in events.data"
                                :key="event.id"
                                class="transition-colors hover:bg-neutral-50 dark:hover:bg-neutral-800/40"
                            >
                                <!-- Title -->
                                <td class="px-4 py-3">
                                    <span
                                        class="block max-w-[200px] truncate text-sm font-medium text-neutral-900 dark:text-white"
                                    >
                                        {{ event.payload?.name ?? '—' }}
                                    </span>
                                </td>

                                <!-- Type pill -->
                                <td class="hidden px-4 py-3 sm:table-cell">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                            typeClass(event.type),
                                        ]"
                                    >
                                        {{ capitalize(event.type) }}
                                    </span>
                                </td>

                                <!-- Status badge -->
                                <td class="px-4 py-3">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                            statusClass(event.status),
                                        ]"
                                    >
                                        {{ capitalize(event.status) }}
                                    </span>
                                </td>

                                <!-- Date -->
                                <td class="hidden px-4 py-3 lg:table-cell">
                                    <span
                                        class="text-xs text-neutral-600 dark:text-neutral-400"
                                    >
                                        {{
                                            formatEventTime(
                                                event.created_time,
                                                event.timezone,
                                                {
                                                    weekday: undefined,
                                                    timeZoneName: undefined,
                                                },
                                            )
                                        }}
                                    </span>
                                </td>

                                <!-- Location -->
                                <td class="hidden px-4 py-3 md:table-cell">
                                    <span
                                        class="max-w-[180px] truncate text-xs text-neutral-600 dark:text-neutral-400"
                                    >
                                        {{ event.location_label ?? '—' }}
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="flex items-center justify-end gap-2"
                                    >
                                        <Link
                                            :href="
                                                admin.events.edit.url(event.id)
                                            "
                                            class="rounded-md px-2.5 py-1 text-xs font-medium text-[#6366f1] transition hover:bg-[#eef2ff] dark:text-[#a5b4fc] dark:hover:bg-[#312e81]/30"
                                        >
                                            Edit
                                        </Link>
                                        <Link
                                            :href="
                                                admin.events.attendees.index.url(
                                                    event.id,
                                                )
                                            "
                                            class="rounded-md px-2.5 py-1 text-xs font-medium text-neutral-600 transition hover:bg-neutral-100 dark:text-neutral-400 dark:hover:bg-neutral-800"
                                        >
                                            Attendees
                                        </Link>
                                        <button
                                            type="button"
                                            class="rounded-md px-2.5 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-900/20"
                                            @click="confirmDelete(event.id)"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="events.data.length === 0">
                                <td
                                    colspan="6"
                                    class="px-4 py-12 text-center text-sm text-neutral-400 dark:text-neutral-500"
                                >
                                    No events found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="events.last_page > 1"
                    class="flex items-center justify-between border-t border-neutral-100 px-4 py-3 dark:border-neutral-800"
                >
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Showing {{ events.from ?? 0 }}–{{ events.to ?? 0 }} of
                        {{ events.total.toLocaleString() }}
                    </p>
                    <nav
                        class="flex items-center gap-1"
                        aria-label="Pagination"
                    >
                        <template
                            v-for="link in events.links"
                            :key="link.label"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                preserve-state
                                class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-md px-2 text-xs font-medium transition"
                                :class="
                                    link.active
                                        ? 'bg-[#6366f1] text-white'
                                        : 'text-neutral-600 hover:bg-neutral-100 dark:text-neutral-400 dark:hover:bg-neutral-800'
                                "
                                >{{ decodeLabel(link.label) }}</Link
                            >
                            <span
                                v-else
                                class="inline-flex h-8 min-w-[2rem] cursor-default items-center justify-center rounded-md px-2 text-xs font-medium text-neutral-300 dark:text-neutral-600"
                                >{{ decodeLabel(link.label) }}</span
                            >
                        </template>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Delete confirm dialog -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="deletingId"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
                    @click.self="cancelDelete"
                >
                    <div
                        class="w-full max-w-sm rounded-2xl border border-neutral-200 bg-white p-6 dark:border-neutral-800 dark:bg-neutral-900"
                        style="box-shadow: var(--shadow-ev-card)"
                    >
                        <h3
                            class="text-base font-semibold text-neutral-900 dark:text-white"
                        >
                            Delete event?
                        </h3>
                        <p
                            class="mt-2 text-sm text-neutral-500 dark:text-neutral-400"
                        >
                            This action cannot be undone. All attendee data for
                            this event will also be removed.
                        </p>
                        <div class="mt-5 flex justify-end gap-3">
                            <button
                                type="button"
                                class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-600 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800"
                                @click="cancelDelete"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-rose-700"
                                @click="doDelete"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
