<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    eventId: string;
    successMessage?: string | null;
}>();

const form = useForm({
    name: '',
    email: '',
});

function submit() {
    form.post(`/events/${props.eventId}/attendees`, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <div class="rounded-xl border bg-card p-5 shadow-sm">
        <h3 class="mb-4 text-base font-semibold">Register Interest</h3>

        <div
            v-if="successMessage"
            class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900/50 dark:bg-green-950/40 dark:text-green-300"
        >
            {{ successMessage }}
        </div>

        <form class="flex flex-col gap-3" @submit.prevent="submit">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-medium" for="ri-name">Your name</label>
                <input
                    id="ri-name"
                    v-model="form.name"
                    type="text"
                    placeholder="Jane Smith"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                    :class="{ 'border-destructive': form.errors.name }"
                />
                <span v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</span>
            </div>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-medium" for="ri-email">Email address</label>
                <input
                    id="ri-email"
                    v-model="form.email"
                    type="email"
                    placeholder="jane@example.com"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                    :class="{ 'border-destructive': form.errors.email }"
                />
                <span v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</span>
            </div>

            <Button type="submit" :disabled="form.processing" class="mt-1 w-full">
                {{ form.processing ? 'Registering…' : 'Register Interest' }}
            </Button>
        </form>
    </div>
</template>
