<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    Mail,
    Users,
} from '@lucide/vue';
import {
    ArcElement,
    CategoryScale,
    Chart as ChartJS,
    Filler,
    Legend,
    LinearScale,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import { computed } from 'vue';
import { Doughnut, Line } from 'vue-chartjs';
import { useAppearance } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import admin from '@/routes/admin';

ChartJS.register(
    ArcElement,
    CategoryScale,
    LinearScale,
    LineElement,
    PointElement,
    Filler,
    Tooltip,
    Legend,
);

const props = defineProps<{
    totalEvents: number;
    upcomingCount: number;
    totalRegistrations: number;
    confirmedRegistrations: number;
    remindersSent: number;
    eventsByStatus: Record<string, number>;
    registrationsOverTime: Record<string, number>;
    topEvents: Array<{ id: string; title: string; attendees_count: number }>;
}>();

const { resolvedAppearance } = useAppearance();

const isDark = computed(() => resolvedAppearance.value === 'dark');

// ── Chart theme helpers ──────────────────────────────────────────────────────
const gridColor = computed(() =>
    isDark.value ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.07)',
);
const tickColor = computed(() => (isDark.value ? '#a1a1aa' : '#71717a'));

// ── KPI cards ────────────────────────────────────────────────────────────────
const kpiCards = computed(() => [
    {
        label: 'Total Events',
        value: props.totalEvents,
        icon: CalendarDays,
        color: 'text-[#6366f1]',
        bg: 'bg-[#eef2ff] dark:bg-[#312e81]/30',
    },
    {
        label: 'Upcoming',
        value: props.upcomingCount,
        icon: CalendarClock,
        color: 'text-amber-500',
        bg: 'bg-amber-50 dark:bg-amber-900/20',
    },
    {
        label: 'Registrations',
        value: props.totalRegistrations,
        icon: Users,
        color: 'text-emerald-500',
        bg: 'bg-emerald-50 dark:bg-emerald-900/20',
    },
    {
        label: 'Confirmed',
        value: props.confirmedRegistrations,
        icon: CheckCircle2,
        color: 'text-sky-500',
        bg: 'bg-sky-50 dark:bg-sky-900/20',
    },
    {
        label: 'Reminders Sent',
        value: props.remindersSent,
        icon: Mail,
        color: 'text-rose-500',
        bg: 'bg-rose-50 dark:bg-rose-900/20',
    },
]);

// ── Registrations over time (line/area chart) ────────────────────────────────
const sortedTimeEntries = computed(() =>
    Object.entries(props.registrationsOverTime).sort(([a], [b]) =>
        a.localeCompare(b),
    ),
);

const lineLabels = computed(() =>
    sortedTimeEntries.value.map(([date]) => date),
);
const lineValues = computed(() => sortedTimeEntries.value.map(([, v]) => v));

const lineData = computed(() => ({
    labels: lineLabels.value,
    datasets: [
        {
            label: 'Registrations',
            data: lineValues.value,
            borderColor: '#6366f1',
            borderWidth: 2,
            pointRadius: 3,
            pointBackgroundColor: '#6366f1',
            fill: true,
            backgroundColor: (ctx: { chart: ChartJS }) => {
                const { ctx: c, chartArea } = ctx.chart;

                if (!chartArea) {
                    return 'rgba(99,102,241,0.12)';
                }

                const gradient = c.createLinearGradient(
                    0,
                    chartArea.top,
                    0,
                    chartArea.bottom,
                );
                gradient.addColorStop(0, 'rgba(99,102,241,0.28)');
                gradient.addColorStop(1, 'rgba(99,102,241,0.02)');

                return gradient;
            },
            tension: 0.4,
        },
    ],
}));

const lineOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index' as const, intersect: false },
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: isDark.value
                ? 'rgba(24,24,27,0.95)'
                : 'rgba(255,255,255,0.97)',
            titleColor: isDark.value ? '#f4f4f5' : '#18181b',
            bodyColor: isDark.value ? '#a1a1aa' : '#71717a',
            borderColor: isDark.value
                ? 'rgba(255,255,255,0.08)'
                : 'rgba(0,0,0,0.08)',
            borderWidth: 1,
            padding: 10,
        },
    },
    scales: {
        x: {
            grid: { color: gridColor.value },
            ticks: {
                color: tickColor.value,
                maxTicksLimit: 8,
                font: { size: 11 },
            },
        },
        y: {
            grid: { color: gridColor.value },
            ticks: {
                color: tickColor.value,
                font: { size: 11 },
                precision: 0,
            },
            beginAtZero: true,
        },
    },
}));

// ── Events by status (doughnut) ───────────────────────────────────────────────
const statusColorMap: Record<string, string> = {
    published: '#6366f1',
    sold_out: '#f59e0b',
    draft: '#a1a1aa',
    cancelled: '#f43f5e',
};

const statusEntries = computed(() => Object.entries(props.eventsByStatus));

const doughnutData = computed(() => ({
    labels: statusEntries.value.map(([k]) =>
        k.replace('_', ' ').replace(/\b\w/g, (c) => c.toUpperCase()),
    ),
    datasets: [
        {
            data: statusEntries.value.map(([, v]) => v),
            backgroundColor: statusEntries.value.map(
                ([k]) => statusColorMap[k] ?? '#a1a1aa',
            ),
            borderWidth: 2,
            borderColor: isDark.value ? '#18181b' : '#ffffff',
            hoverOffset: 6,
        },
    ],
}));

const doughnutOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    cutout: '68%',
    plugins: {
        legend: {
            position: 'bottom' as const,
            labels: {
                color: tickColor.value,
                padding: 14,
                font: { size: 12 },
                usePointStyle: true,
                pointStyleWidth: 10,
            },
        },
        tooltip: {
            backgroundColor: isDark.value
                ? 'rgba(24,24,27,0.95)'
                : 'rgba(255,255,255,0.97)',
            titleColor: isDark.value ? '#f4f4f5' : '#18181b',
            bodyColor: isDark.value ? '#a1a1aa' : '#71717a',
            borderColor: isDark.value
                ? 'rgba(255,255,255,0.08)'
                : 'rgba(0,0,0,0.08)',
            borderWidth: 1,
            padding: 10,
        },
    },
}));

const hasStatusData = computed(() =>
    statusEntries.value.some(([, v]) => v > 0),
);
const hasTimeData = computed(() => lineValues.value.some((v) => v > 0));
</script>

<template>
    <AppLayout
        :breadcrumbs="[
            { title: 'Admin Dashboard', href: admin.dashboard.url() },
        ]"
    >
        <div class="flex flex-col gap-6 px-4 py-6 sm:px-6 lg:px-8">
            <!-- Page heading -->
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-white"
                >
                    Dashboard
                </h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Overview of your events and registrations
                </p>
            </div>

            <!-- KPI cards -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                <div
                    v-for="card in kpiCards"
                    :key="card.label"
                    class="flex flex-col gap-3 rounded-2xl border border-neutral-200/70 bg-white p-5 dark:border-neutral-800/60 dark:bg-neutral-900"
                    style="box-shadow: var(--shadow-ev-card)"
                >
                    <div class="flex items-center justify-between">
                        <span
                            class="text-xs font-medium tracking-wide text-neutral-500 uppercase dark:text-neutral-400"
                        >
                            {{ card.label }}
                        </span>
                        <span
                            :class="[
                                'flex h-8 w-8 items-center justify-center rounded-xl',
                                card.bg,
                            ]"
                        >
                            <component
                                :is="card.icon"
                                :class="['h-4 w-4', card.color]"
                            />
                        </span>
                    </div>
                    <span
                        class="text-3xl font-bold text-neutral-900 tabular-nums dark:text-white"
                    >
                        {{ card.value.toLocaleString() }}
                    </span>
                </div>
            </div>

            <!-- Charts row -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <!-- Registrations over time (area) — 2/3 width -->
                <div
                    class="flex flex-col gap-4 rounded-2xl border border-neutral-200/70 bg-white p-5 lg:col-span-2 dark:border-neutral-800/60 dark:bg-neutral-900"
                    style="box-shadow: var(--shadow-ev-card)"
                >
                    <div>
                        <h2
                            class="text-sm font-semibold text-neutral-900 dark:text-white"
                        >
                            Registrations over time
                        </h2>
                        <p
                            class="text-xs text-neutral-500 dark:text-neutral-400"
                        >
                            Last 30 days
                        </p>
                    </div>
                    <div v-if="hasTimeData" class="h-56">
                        <Line :data="lineData" :options="lineOptions" />
                    </div>
                    <div
                        v-else
                        class="flex h-56 items-center justify-center rounded-xl bg-neutral-50 dark:bg-neutral-800/50"
                    >
                        <p
                            class="text-sm text-neutral-400 dark:text-neutral-500"
                        >
                            No registrations in the last 30 days
                        </p>
                    </div>
                </div>

                <!-- Events by status (doughnut) — 1/3 width -->
                <div
                    class="flex flex-col gap-4 rounded-2xl border border-neutral-200/70 bg-white p-5 dark:border-neutral-800/60 dark:bg-neutral-900"
                    style="box-shadow: var(--shadow-ev-card)"
                >
                    <div>
                        <h2
                            class="text-sm font-semibold text-neutral-900 dark:text-white"
                        >
                            Events by status
                        </h2>
                        <p
                            class="text-xs text-neutral-500 dark:text-neutral-400"
                        >
                            Current distribution
                        </p>
                    </div>
                    <div v-if="hasStatusData" class="h-56">
                        <Doughnut
                            :data="doughnutData"
                            :options="doughnutOptions"
                        />
                    </div>
                    <div
                        v-else
                        class="flex h-56 items-center justify-center rounded-xl bg-neutral-50 dark:bg-neutral-800/50"
                    >
                        <p
                            class="text-sm text-neutral-400 dark:text-neutral-500"
                        >
                            No events yet
                        </p>
                    </div>
                </div>
            </div>

            <!-- Top events panel -->
            <div
                class="rounded-2xl border border-neutral-200/70 bg-white dark:border-neutral-800/60 dark:bg-neutral-900"
                style="box-shadow: var(--shadow-ev-card)"
            >
                <div
                    class="flex items-center justify-between border-b border-neutral-100 px-5 py-4 dark:border-neutral-800"
                >
                    <h2
                        class="text-sm font-semibold text-neutral-900 dark:text-white"
                    >
                        Top events by attendance
                    </h2>
                    <Link
                        :href="admin.events.index.url()"
                        class="text-xs font-medium text-[#6366f1] transition-colors hover:text-[#4f46e5] dark:text-[#a5b4fc] dark:hover:text-[#818cf8]"
                    >
                        View all
                    </Link>
                </div>

                <div v-if="topEvents.length > 0">
                    <div
                        v-for="(event, idx) in topEvents"
                        :key="event.id"
                        :class="[
                            'flex items-center gap-4 px-5 py-3.5 transition-colors hover:bg-neutral-50 dark:hover:bg-neutral-800/50',
                            idx < topEvents.length - 1
                                ? 'border-b border-neutral-100 dark:border-neutral-800'
                                : '',
                        ]"
                    >
                        <!-- Rank badge -->
                        <span
                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-xs font-bold text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400"
                        >
                            {{ idx + 1 }}
                        </span>

                        <!-- Title -->
                        <span
                            class="min-w-0 flex-1 truncate text-sm font-medium text-neutral-800 dark:text-neutral-200"
                        >
                            {{ event.title }}
                        </span>

                        <!-- Attendee count -->
                        <span
                            class="shrink-0 text-sm text-neutral-500 tabular-nums dark:text-neutral-400"
                        >
                            {{ event.attendees_count.toLocaleString() }}
                            <span class="hidden sm:inline">attendees</span>
                        </span>

                        <!-- Edit link -->
                        <Link
                            :href="admin.events.edit.url(event.id)"
                            class="shrink-0 rounded-lg px-2.5 py-1 text-xs font-medium text-[#6366f1] transition-colors hover:bg-[#eef2ff] dark:text-[#a5b4fc] dark:hover:bg-[#312e81]/30"
                        >
                            Edit
                        </Link>
                    </div>
                </div>

                <div v-else class="flex items-center justify-center px-5 py-10">
                    <p class="text-sm text-neutral-400 dark:text-neutral-500">
                        No events to display yet
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
