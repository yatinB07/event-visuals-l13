<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import EventForm from '@/components/admin/EventForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import admin from '@/routes/admin';

const { statuses, types } = defineProps<{
    statuses: string[];
    types: string[];
}>();

const form = useForm({
    title: '',
    description: '',
    venue_name: '',
    type: '',
    status: '',
    starts_at: '',
    ends_at: '',
    capacity: '',
    min_price: '',
    currency: 'USD',
    latitude: '',
    longitude: '',
    tags: [] as string[],
});

function submit(): void {
    form.post(admin.events.store.url());
}
</script>

<template>
    <AppLayout
        :breadcrumbs="[
            { title: 'Events', href: admin.events.index.url() },
            { title: 'New Event', href: admin.events.create.url() },
        ]"
    >
        <div class="flex flex-col gap-6 px-4 py-6 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-white"
                    >
                        New Event
                    </h1>
                    <p
                        class="mt-1 text-sm text-neutral-500 dark:text-neutral-400"
                    >
                        Create a new event
                    </p>
                </div>
                <Link
                    :href="admin.events.index.url()"
                    class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-600 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800"
                >
                    Cancel
                </Link>
            </div>

            <!-- Form -->
            <EventForm
                :form="form"
                :statuses="statuses"
                :types="types"
                mode="create"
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
                    <span v-if="form.processing">Creating…</span>
                    <span v-else>Create Event</span>
                </button>
            </div>
        </div>
    </AppLayout>
</template>
