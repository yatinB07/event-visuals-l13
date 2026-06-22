<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

interface FormState {
    name: string;
    email: string;
    message: string;
}

const form = ref<FormState>({ name: '', email: '', message: '' });
const submitted = ref(false);
const errors = ref<Partial<FormState>>({});

function validate(): boolean {
    errors.value = {};

    if (!form.value.name.trim()) {
        errors.value.name = 'Name is required.';
    }

    if (!form.value.email.trim()) {
        errors.value.email = 'Email is required.';
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.value.email)) {
        errors.value.email = 'Please enter a valid email.';
    }

    if (!form.value.message.trim()) {
        errors.value.message = 'Message is required.';
    }

    return Object.keys(errors.value).length === 0;
}

function handleSubmit() {
    if (!validate()) {
        return;
    }

    // Demo only — no backend post
    submitted.value = true;
}

function resetForm() {
    form.value = { name: '', email: '', message: '' };
    errors.value = {};
    submitted.value = false;
}
</script>

<template>
    <PublicLayout>
        <Head title="Contact — Event Visuals" />

        <!-- ── Page hero ── -->
        <section class="bg-white dark:bg-[#0a0a0a]">
            <div
                class="mx-auto max-w-screen-xl px-4 pt-20 pb-12 text-center sm:px-6 sm:pt-28"
            >
                <span
                    class="mb-6 inline-flex items-center gap-2 rounded-full border border-[#c7d2fe] bg-[#eef2ff] px-3.5 py-1 text-xs font-semibold text-[#4338ca] dark:border-[#3730a3]/50 dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                >
                    Get in touch
                </span>
                <h1
                    class="text-4xl font-bold tracking-tight text-neutral-900 sm:text-5xl dark:text-white"
                >
                    We'd love to
                    <span class="text-[#6366f1]">hear from you</span>
                </h1>
                <p
                    class="mx-auto mt-4 max-w-md text-lg text-neutral-500 dark:text-neutral-400"
                >
                    Questions, feedback, or partnership ideas — drop us a line
                    and we'll get back to you promptly.
                </p>
            </div>
        </section>

        <!-- ── Two-column layout ── -->
        <section class="mx-auto max-w-screen-xl px-4 pb-20 sm:px-6">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-5 lg:gap-16">
                <!-- Form column (wider) -->
                <div class="lg:col-span-3">
                    <!-- Success state -->
                    <Transition
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="opacity-0 translate-y-3"
                        enter-to-class="opacity-100 translate-y-0"
                    >
                        <div
                            v-if="submitted"
                            class="rounded-2xl border border-[#c7d2fe] bg-[#eef2ff] p-8 text-center dark:border-[#3730a3]/50 dark:bg-[#312e81]/20"
                        >
                            <span
                                class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-[#6366f1] shadow-ev-card"
                            >
                                <svg
                                    class="h-6 w-6 text-white"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    aria-hidden="true"
                                >
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            </span>
                            <h3
                                class="text-xl font-bold text-neutral-900 dark:text-white"
                            >
                                Message sent!
                            </h3>
                            <p
                                class="mt-2 text-neutral-500 dark:text-neutral-400"
                            >
                                Thanks for reaching out. We'll be in touch
                                within one business day.
                            </p>
                            <button
                                type="button"
                                class="mt-6 inline-flex items-center rounded-full bg-[#6366f1] px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#4f46e5]"
                                @click="resetForm"
                            >
                                Send another
                            </button>
                        </div>
                    </Transition>

                    <!-- Contact form -->
                    <form
                        v-if="!submitted"
                        class="space-y-5"
                        novalidate
                        @submit.prevent="handleSubmit"
                    >
                        <!-- Name -->
                        <div>
                            <label
                                for="contact-name"
                                class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                            >
                                Full name
                                <span class="text-rose-500" aria-hidden="true"
                                    >*</span
                                >
                            </label>
                            <input
                                id="contact-name"
                                v-model="form.name"
                                type="text"
                                autocomplete="name"
                                placeholder="Alex Johnson"
                                class="luma-input w-full rounded-xl border border-neutral-200 bg-white px-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 transition-colors dark:border-neutral-700 dark:bg-[#171717] dark:text-white dark:placeholder-neutral-500"
                                :class="
                                    errors.name
                                        ? 'border-rose-400 dark:border-rose-600'
                                        : ''
                                "
                                :aria-invalid="!!errors.name"
                                :aria-describedby="
                                    errors.name
                                        ? 'contact-name-error'
                                        : undefined
                                "
                            />
                            <p
                                v-if="errors.name"
                                id="contact-name-error"
                                class="mt-1.5 text-xs text-rose-500"
                            >
                                {{ errors.name }}
                            </p>
                        </div>

                        <!-- Email -->
                        <div>
                            <label
                                for="contact-email"
                                class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                            >
                                Email address
                                <span class="text-rose-500" aria-hidden="true"
                                    >*</span
                                >
                            </label>
                            <input
                                id="contact-email"
                                v-model="form.email"
                                type="email"
                                autocomplete="email"
                                placeholder="you@example.com"
                                class="luma-input w-full rounded-xl border border-neutral-200 bg-white px-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 transition-colors dark:border-neutral-700 dark:bg-[#171717] dark:text-white dark:placeholder-neutral-500"
                                :class="
                                    errors.email
                                        ? 'border-rose-400 dark:border-rose-600'
                                        : ''
                                "
                                :aria-invalid="!!errors.email"
                                :aria-describedby="
                                    errors.email
                                        ? 'contact-email-error'
                                        : undefined
                                "
                            />
                            <p
                                v-if="errors.email"
                                id="contact-email-error"
                                class="mt-1.5 text-xs text-rose-500"
                            >
                                {{ errors.email }}
                            </p>
                        </div>

                        <!-- Message -->
                        <div>
                            <label
                                for="contact-message"
                                class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                            >
                                Message
                                <span class="text-rose-500" aria-hidden="true"
                                    >*</span
                                >
                            </label>
                            <textarea
                                id="contact-message"
                                v-model="form.message"
                                rows="5"
                                placeholder="Tell us what's on your mind…"
                                class="luma-input w-full resize-none rounded-xl border border-neutral-200 bg-white px-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 transition-colors dark:border-neutral-700 dark:bg-[#171717] dark:text-white dark:placeholder-neutral-500"
                                :class="
                                    errors.message
                                        ? 'border-rose-400 dark:border-rose-600'
                                        : ''
                                "
                                :aria-invalid="!!errors.message"
                                :aria-describedby="
                                    errors.message
                                        ? 'contact-message-error'
                                        : undefined
                                "
                            />
                            <p
                                v-if="errors.message"
                                id="contact-message-error"
                                class="mt-1.5 text-xs text-rose-500"
                            >
                                {{ errors.message }}
                            </p>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#6366f1] px-6 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#4f46e5]"
                        >
                            Send message
                            <svg
                                width="16"
                                height="16"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.2"
                                stroke-linecap="round"
                                aria-hidden="true"
                            >
                                <line x1="22" y1="2" x2="11" y2="13" />
                                <polygon points="22 2 15 22 11 13 2 9 22 2" />
                            </svg>
                        </button>
                    </form>
                </div>

                <!-- Info panel -->
                <div class="lg:col-span-2">
                    <div class="sticky top-24 space-y-5">
                        <div
                            class="rounded-2xl border border-neutral-100 bg-white p-6 shadow-ev-card dark:border-neutral-800 dark:bg-[#171717]"
                        >
                            <h3
                                class="mb-5 font-semibold text-neutral-900 dark:text-white"
                            >
                                Contact details
                            </h3>
                            <ul class="space-y-4">
                                <li class="flex items-start gap-3">
                                    <span
                                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#eef2ff] dark:bg-[#312e81]/30"
                                    >
                                        <svg
                                            class="h-4 w-4 text-[#6366f1]"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"
                                            />
                                            <polyline points="22,6 12,13 2,6" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p
                                            class="text-xs font-semibold tracking-wider text-neutral-400 uppercase"
                                        >
                                            Email
                                        </p>
                                        <a
                                            href="mailto:hello@eventvisuals.io"
                                            class="mt-0.5 text-sm text-neutral-700 transition-colors hover:text-[#6366f1] dark:text-neutral-300 dark:hover:text-[#a5b4fc]"
                                        >
                                            hello@eventvisuals.io
                                        </a>
                                    </div>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span
                                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#eef2ff] dark:bg-[#312e81]/30"
                                    >
                                        <svg
                                            class="h-4 w-4 text-[#6366f1]"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.64 14a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.55 3h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 10.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 17z"
                                            />
                                        </svg>
                                    </span>
                                    <div>
                                        <p
                                            class="text-xs font-semibold tracking-wider text-neutral-400 uppercase"
                                        >
                                            Phone
                                        </p>
                                        <p
                                            class="mt-0.5 text-sm text-neutral-700 dark:text-neutral-300"
                                        >
                                            +1 (555) 000-1234
                                        </p>
                                    </div>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span
                                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#eef2ff] dark:bg-[#312e81]/30"
                                    >
                                        <svg
                                            class="h-4 w-4 text-[#6366f1]"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"
                                            />
                                            <circle cx="12" cy="10" r="3" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p
                                            class="text-xs font-semibold tracking-wider text-neutral-400 uppercase"
                                        >
                                            Location
                                        </p>
                                        <p
                                            class="mt-0.5 text-sm text-neutral-700 dark:text-neutral-300"
                                        >
                                            San Francisco, CA · Remote-first
                                        </p>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <div
                            class="rounded-2xl border border-neutral-100 bg-[#eef2ff] p-6 dark:border-neutral-800 dark:bg-[#312e81]/20"
                        >
                            <h4
                                class="mb-2 font-semibold text-[#4338ca] dark:text-[#a5b4fc]"
                            >
                                Response time
                            </h4>
                            <p
                                class="text-sm leading-relaxed text-[#4f46e5]/80 dark:text-[#a5b4fc]/70"
                            >
                                We typically respond within one business day.
                                For urgent matters, reach us directly by phone.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
