<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{
    eventId: string;
    successMessage?: string | null;
}>();

const emit = defineEmits<{
    success: [];
}>();

const form = useForm({
    name: '',
    email: '',
});

function submit() {
    form.post(`/events/${props.eventId}/attendees`, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('success');
        },
    });
}
</script>

<template>
    <div class="border-t border-neutral-100 pt-6 dark:border-neutral-800">
        <h3 class="mb-4 text-sm font-semibold text-neutral-900 dark:text-white">
            Quick registration
        </h3>

        <div
            v-if="successMessage"
            class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300"
        >
            {{ successMessage }}
        </div>

        <form class="flex flex-col gap-3" @submit.prevent="submit">
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <input
                    id="ri-name"
                    v-model="form.name"
                    type="text"
                    placeholder="Your name"
                    :aria-invalid="!!form.errors.name"
                    :aria-describedby="form.errors.name ? 'ri-name-error' : undefined"
                    class="luma-input flex-1 rounded-xl border bg-neutral-50 px-4 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 dark:bg-[#0f0f0f] dark:text-neutral-100 dark:placeholder:text-neutral-600"
                    :class="
                        form.errors.name
                            ? 'border-rose-400'
                            : 'border-neutral-200 dark:border-neutral-700'
                    "
                />
                <span v-if="form.errors.name" id="ri-name-error" class="text-xs text-rose-500">{{
                    form.errors.name
                }}</span>
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <input
                    id="ri-email"
                    v-model="form.email"
                    type="email"
                    placeholder="Email address"
                    :aria-invalid="!!form.errors.email"
                    :aria-describedby="form.errors.email ? 'ri-email-error' : undefined"
                    class="luma-input flex-1 rounded-xl border bg-neutral-50 px-4 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 dark:bg-[#0f0f0f] dark:text-neutral-100 dark:placeholder:text-neutral-600"
                    :class="
                        form.errors.email
                            ? 'border-rose-400'
                            : 'border-neutral-200 dark:border-neutral-700'
                    "
                />
                <span v-if="form.errors.email" id="ri-email-error" class="text-xs text-rose-500">{{
                    form.errors.email
                }}</span>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full rounded-xl bg-[#6366f1] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#4f46e5] disabled:cursor-not-allowed disabled:opacity-60"
            >
                {{ form.processing ? 'Registering…' : 'Submit' }}
            </button>
        </form>

        <p class="mt-2 text-xs text-neutral-400">
            By registering you agree to our Terms of Service and Privacy Policy.
        </p>
    </div>
</template>
