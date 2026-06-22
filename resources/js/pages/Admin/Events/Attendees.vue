<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import admin from '@/routes/admin';

interface AttendeeRow {
    id: string;
    name: string;
    email: string;
    created_at: string;
    confirmation_sent_at: string | null;
    reminder_3d_sent_at: string | null;
    reminder_24h_sent_at: string | null;
}

interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Paginator {
    data: AttendeeRow[];
    links: PaginatorLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

interface EventModel {
    id: string;
    payload?: { name?: string };
    status?: string;
}

defineProps<{
    event: EventModel;
    attendees: Paginator;
}>();

function formatDate(dateStr: string | null): string {
    if (!dateStr) {
        return '—';
    }

    return new Intl.DateTimeFormat('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(new Date(dateStr));
}

function decodeLabel(label: string): string {
    const txt = document.createElement('textarea');
    txt.innerHTML = label;

    return txt.value;
}
</script>

<template>
    <AppLayout
        :breadcrumbs="[
            { title: 'Events', href: admin.events.index.url() },
            {
                title: event.payload?.name ?? 'Event',
                href: admin.events.edit.url(event.id),
            },
            {
                title: 'Attendees',
                href: admin.events.attendees.index.url(event.id),
            },
        ]"
    >
        <div class="flex flex-col gap-6 px-4 py-6 sm:px-6 lg:px-8">
            <!-- Header -->
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1
                        class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-white"
                    >
                        Attendees
                    </h1>
                    <p
                        class="mt-1 text-sm text-neutral-500 dark:text-neutral-400"
                    >
                        {{ event.payload?.name ?? 'Event' }} &mdash;
                        {{ attendees.total.toLocaleString() }} registered
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Export CSV (browser download, plain anchor) -->
                    <a
                        :href="admin.events.attendees.export.url(event.id)"
                        class="inline-flex items-center gap-2 rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800"
                    >
                        <svg
                            class="h-4 w-4"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        Export CSV
                    </a>

                    <!-- Back to edit -->
                    <Link
                        :href="admin.events.edit.url(event.id)"
                        class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-600 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800"
                    >
                        &larr; Back to Event
                    </Link>
                </div>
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
                                    Name
                                </th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-neutral-500 uppercase dark:text-neutral-400"
                                >
                                    Email
                                </th>
                                <th
                                    class="hidden px-4 py-3 text-left text-xs font-semibold tracking-wide text-neutral-500 uppercase sm:table-cell dark:text-neutral-400"
                                >
                                    Registered
                                </th>
                                <th
                                    class="hidden px-4 py-3 text-left text-xs font-semibold tracking-wide text-neutral-500 uppercase md:table-cell dark:text-neutral-400"
                                >
                                    Confirmed
                                </th>
                                <th
                                    class="hidden px-4 py-3 text-left text-xs font-semibold tracking-wide text-neutral-500 uppercase lg:table-cell dark:text-neutral-400"
                                >
                                    Reminders
                                </th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-neutral-100 dark:divide-neutral-800"
                        >
                            <tr
                                v-for="attendee in attendees.data"
                                :key="attendee.id"
                                class="transition-colors hover:bg-neutral-50 dark:hover:bg-neutral-800/40"
                            >
                                <td
                                    class="px-4 py-3 text-sm font-medium text-neutral-900 dark:text-white"
                                >
                                    {{ attendee.name }}
                                </td>
                                <td
                                    class="px-4 py-3 text-sm text-neutral-600 dark:text-neutral-400"
                                >
                                    {{ attendee.email }}
                                </td>
                                <td
                                    class="hidden px-4 py-3 text-xs text-neutral-600 sm:table-cell dark:text-neutral-400"
                                >
                                    {{ formatDate(attendee.created_at) }}
                                </td>
                                <td class="hidden px-4 py-3 md:table-cell">
                                    <span
                                        v-if="attendee.confirmation_sent_at"
                                        class="inline-flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400"
                                    >
                                        <svg
                                            class="h-3.5 w-3.5"
                                            viewBox="0 0 20 20"
                                            fill="currentColor"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                        Sent
                                    </span>
                                    <span
                                        v-else
                                        class="text-xs text-neutral-400 dark:text-neutral-600"
                                    >
                                        Pending
                                    </span>
                                </td>
                                <td class="hidden px-4 py-3 lg:table-cell">
                                    <div class="flex flex-col gap-0.5">
                                        <span
                                            class="text-xs"
                                            :class="
                                                attendee.reminder_3d_sent_at
                                                    ? 'text-emerald-600 dark:text-emerald-400'
                                                    : 'text-neutral-400 dark:text-neutral-600'
                                            "
                                        >
                                            3-day:
                                            {{
                                                attendee.reminder_3d_sent_at
                                                    ? 'sent'
                                                    : '—'
                                            }}
                                        </span>
                                        <span
                                            class="text-xs"
                                            :class="
                                                attendee.reminder_24h_sent_at
                                                    ? 'text-emerald-600 dark:text-emerald-400'
                                                    : 'text-neutral-400 dark:text-neutral-600'
                                            "
                                        >
                                            24h:
                                            {{
                                                attendee.reminder_24h_sent_at
                                                    ? 'sent'
                                                    : '—'
                                            }}
                                        </span>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="attendees.data.length === 0">
                                <td
                                    colspan="5"
                                    class="px-4 py-12 text-center text-sm text-neutral-400 dark:text-neutral-500"
                                >
                                    No attendees registered for this event yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="attendees.last_page > 1"
                    class="flex items-center justify-between border-t border-neutral-100 px-4 py-3 dark:border-neutral-800"
                >
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Showing {{ attendees.from ?? 0 }}–{{
                            attendees.to ?? 0
                        }}
                        of
                        {{ attendees.total.toLocaleString() }}
                    </p>
                    <nav
                        class="flex items-center gap-1"
                        aria-label="Pagination"
                    >
                        <template
                            v-for="link in attendees.links"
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
    </AppLayout>
</template>
