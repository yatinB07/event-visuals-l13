<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AvailabilityBadge from '@/components/events/AvailabilityBadge.vue';
import CapacityBar from '@/components/events/CapacityBar.vue';
import EventImageCarousel from '@/components/events/EventImageCarousel.vue';
import EventLocationMap from '@/components/events/EventLocationMap.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatEventTime, formatPrice } from '@/lib/formatEventTime';
import type { EventDetail } from '@/types/event';

const props = defineProps<{ event: EventDetail }>();

// Local optimistic attendees count — incremented on successful registration
const localAttendeesCount = ref(props.event.attendees_count);

const form = useForm({ name: '', email: '' });

function submitRegistration() {
    form.post(`/events/${props.event.id}/attendees`, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            // Optimistically increment; then reload only the event prop to sync availability
            localAttendeesCount.value += 1;
            router.reload({ only: ['event'] });
        },
    });
}

// Formatted dates
function fmtDate(ts: number) {
    return formatEventTime(ts, props.event.timezone, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
        timeZone: props.event.timezone,
    });
}
</script>

<template>
    <PublicLayout>
        <Head :title="event.title" />

        <div class="mx-auto max-w-screen-lg px-4 py-8 sm:px-6">
            <!-- Back link -->
            <div class="mb-6">
                <Link
                    href="/events"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-500 transition-colors hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white"
                >
                    <svg
                        class="h-4 w-4"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true"
                    >
                        <polyline points="15 18 9 12 15 6" />
                    </svg>
                    Back to events
                </Link>
            </div>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <!-- ── Left / main column ─────────────────────────────────── -->
                <div class="flex flex-col gap-6 lg:col-span-2">
                    <!-- Hero image gallery with availability badge overlay -->
                    <div class="relative overflow-hidden rounded-2xl">
                        <EventImageCarousel
                            :images="event.image_urls"
                            :title="event.title"
                            :hero="true"
                        />
                        <div
                            v-if="event.availability !== 'available'"
                            class="absolute top-4 left-4 z-10"
                        >
                            <AvailabilityBadge
                                :availability="event.availability"
                            />
                        </div>
                    </div>

                    <!-- Title + type pill -->
                    <div>
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                v-if="event.type"
                                class="rounded-full bg-[#eef2ff] px-3 py-1 text-xs font-semibold text-[#4338ca] capitalize dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                            >
                                {{ event.type }}
                            </span>
                            <AvailabilityBadge
                                v-if="event.availability !== 'available'"
                                :availability="event.availability"
                            />
                        </div>
                        <h1
                            class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl dark:text-white"
                        >
                            {{ event.title }}
                        </h1>
                    </div>

                    <!-- Date + location row -->
                    <div class="flex flex-col gap-3">
                        <!-- Date -->
                        <div class="flex items-start gap-2.5">
                            <svg
                                class="mt-0.5 h-4 w-4 shrink-0 text-neutral-400"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                aria-hidden="true"
                            >
                                <rect
                                    x="3"
                                    y="4"
                                    width="18"
                                    height="18"
                                    rx="2"
                                />
                                <line x1="16" y1="2" x2="16" y2="6" />
                                <line x1="8" y1="2" x2="8" y2="6" />
                                <line x1="3" y1="10" x2="21" y2="10" />
                            </svg>
                            <div>
                                <p
                                    class="text-sm font-medium text-neutral-800 dark:text-neutral-200"
                                >
                                    {{ fmtDate(event.starts_at) }}
                                </p>
                                <p
                                    v-if="event.ends_at"
                                    class="text-xs text-neutral-400"
                                >
                                    Ends: {{ fmtDate(event.ends_at) }}
                                </p>
                            </div>
                        </div>

                        <!-- Location + venue -->
                        <div class="flex items-start gap-2.5">
                            <svg
                                class="mt-0.5 h-4 w-4 shrink-0 text-neutral-400"
                                viewBox="0 0 16 16"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                aria-hidden="true"
                            >
                                <path
                                    d="M8 1.5A4.5 4.5 0 0 1 12.5 6c0 3.5-4.5 8-4.5 8S3.5 9.5 3.5 6A4.5 4.5 0 0 1 8 1.5z"
                                />
                                <circle cx="8" cy="6" r="1.5" />
                            </svg>
                            <div>
                                <p
                                    class="text-sm font-medium text-neutral-800 dark:text-neutral-200"
                                >
                                    {{ event.location_label }}
                                </p>
                                <p
                                    v-if="event.venue_name"
                                    class="text-xs text-neutral-400"
                                >
                                    {{ event.venue_name }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div
                        v-if="event.description"
                        class="rounded-2xl border border-neutral-100 bg-white p-5 dark:border-neutral-800 dark:bg-[#111]"
                    >
                        <h2
                            class="mb-3 text-sm font-semibold tracking-widest text-neutral-400 uppercase"
                        >
                            About this event
                        </h2>
                        <p
                            class="text-sm leading-relaxed whitespace-pre-line text-neutral-700 dark:text-neutral-300"
                        >
                            {{ event.description }}
                        </p>
                    </div>

                    <!-- Tags -->
                    <div v-if="event.tags.length" class="flex flex-wrap gap-2">
                        <span
                            v-for="tag in event.tags"
                            :key="tag"
                            class="rounded-full border border-[#c7d2fe] bg-[#eef2ff] px-3 py-1.5 text-xs font-medium text-[#4338ca] dark:border-[#3730a3]/50 dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                        >
                            {{ tag }}
                        </span>
                    </div>

                    <!-- Location map -->
                    <div
                        v-if="event.latitude && event.longitude"
                        class="flex flex-col gap-2"
                    >
                        <h2
                            class="text-sm font-semibold text-neutral-900 dark:text-white"
                        >
                            Location
                        </h2>
                        <EventLocationMap
                            :latitude="event.latitude"
                            :longitude="event.longitude"
                            :label="`${event.venue_name} · ${event.location_label}`"
                        />
                    </div>
                </div>

                <!-- ── Right / sidebar column ─────────────────────────────── -->
                <div class="flex flex-col gap-5">
                    <!-- Details card -->
                    <div
                        class="rounded-2xl border border-neutral-100 bg-white p-5 dark:border-neutral-800 dark:bg-[#111]"
                    >
                        <h2
                            class="mb-4 text-sm font-semibold tracking-widest text-neutral-400 uppercase"
                        >
                            Event details
                        </h2>

                        <dl class="flex flex-col gap-4">
                            <div>
                                <dt
                                    class="mb-0.5 text-[10px] font-semibold tracking-widest text-neutral-400 uppercase"
                                >
                                    Price
                                </dt>
                                <dd
                                    class="text-sm font-semibold text-[#4f46e5] dark:text-[#a5b4fc]"
                                >
                                    {{
                                        formatPrice(
                                            event.min_price,
                                            event.currency,
                                        )
                                    }}
                                </dd>
                            </div>

                            <div>
                                <dt
                                    class="mb-0.5 text-[10px] font-semibold tracking-widest text-neutral-400 uppercase"
                                >
                                    Starts
                                </dt>
                                <dd
                                    class="text-sm font-medium text-neutral-800 dark:text-neutral-200"
                                >
                                    {{
                                        formatEventTime(
                                            event.starts_at,
                                            event.timezone,
                                        )
                                    }}
                                </dd>
                            </div>

                            <div v-if="event.ends_at">
                                <dt
                                    class="mb-0.5 text-[10px] font-semibold tracking-widest text-neutral-400 uppercase"
                                >
                                    Ends
                                </dt>
                                <dd
                                    class="text-sm font-medium text-neutral-800 dark:text-neutral-200"
                                >
                                    {{
                                        formatEventTime(
                                            event.ends_at,
                                            event.timezone,
                                        )
                                    }}
                                </dd>
                            </div>

                            <div v-if="event.venue_name">
                                <dt
                                    class="mb-0.5 text-[10px] font-semibold tracking-widest text-neutral-400 uppercase"
                                >
                                    Venue
                                </dt>
                                <dd
                                    class="text-sm font-medium text-neutral-800 dark:text-neutral-200"
                                >
                                    {{ event.venue_name }}
                                </dd>
                            </div>

                            <div v-if="event.capacity">
                                <dt
                                    class="mb-0.5 text-[10px] font-semibold tracking-widest text-neutral-400 uppercase"
                                >
                                    Capacity
                                </dt>
                                <dd
                                    class="text-sm font-medium text-neutral-800 dark:text-neutral-200"
                                >
                                    {{ event.capacity.toLocaleString() }}
                                </dd>
                            </div>
                        </dl>

                        <!-- Capacity / attendance bar -->
                        <div
                            class="mt-5 border-t border-neutral-100 pt-4 dark:border-neutral-800"
                        >
                            <CapacityBar
                                :attendees-count="localAttendeesCount"
                                :capacity="event.capacity"
                                :availability="event.availability"
                            />
                        </div>
                    </div>

                    <!-- Add to Calendar (.ics download) -->
                    <a
                        :href="`/events/${event.id}/calendar`"
                        title="Add to Calendar"
                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-neutral-200 bg-white px-4 py-2.5 text-sm font-semibold text-neutral-700 transition-colors hover:border-[#6366f1] hover:text-[#6366f1] dark:border-neutral-700 dark:bg-[#171717] dark:text-neutral-200"
                        aria-label="Add this event to your calendar"
                    >
                        <svg
                            class="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <line x1="16" y1="2" x2="16" y2="6" />
                            <line x1="8" y1="2" x2="8" y2="6" />
                            <line x1="3" y1="10" x2="21" y2="10" />
                        </svg>
                        Add to Calendar
                    </a>

                    <!-- Quick registration form -->
                    <div
                        class="rounded-2xl border border-neutral-100 bg-white p-5 dark:border-neutral-800 dark:bg-[#111]"
                    >
                        <h2
                            class="mb-4 text-sm font-semibold tracking-widest text-neutral-400 uppercase"
                        >
                            Quick registration
                        </h2>

                        <!-- Success banner -->
                        <div
                            v-if="form.wasSuccessful"
                            class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300"
                        >
                            You're registered! See you there.
                        </div>

                        <form
                            class="flex flex-col gap-3"
                            @submit.prevent="submitRegistration"
                        >
                            <div class="flex flex-col gap-1">
                                <input
                                    v-model="form.name"
                                    type="text"
                                    placeholder="Your name"
                                    class="luma-input w-full rounded-xl border bg-neutral-50 px-4 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 dark:bg-[#0f0f0f] dark:text-neutral-100 dark:placeholder:text-neutral-600"
                                    :class="
                                        form.errors.name
                                            ? 'border-rose-400'
                                            : 'border-neutral-200 dark:border-neutral-700'
                                    "
                                />
                                <span
                                    v-if="form.errors.name"
                                    class="text-xs text-rose-500"
                                >
                                    {{ form.errors.name }}
                                </span>
                            </div>

                            <div class="flex flex-col gap-1">
                                <input
                                    v-model="form.email"
                                    type="email"
                                    placeholder="Email address"
                                    class="luma-input w-full rounded-xl border bg-neutral-50 px-4 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 dark:bg-[#0f0f0f] dark:text-neutral-100 dark:placeholder:text-neutral-600"
                                    :class="
                                        form.errors.email
                                            ? 'border-rose-400'
                                            : 'border-neutral-200 dark:border-neutral-700'
                                    "
                                />
                                <span
                                    v-if="form.errors.email"
                                    class="text-xs text-rose-500"
                                >
                                    {{ form.errors.email }}
                                </span>
                            </div>

                            <button
                                type="submit"
                                :disabled="
                                    form.processing ||
                                    event.availability === 'sold_out'
                                "
                                class="w-full rounded-xl bg-[#6366f1] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#4f46e5] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span v-if="event.availability === 'sold_out'">
                                    Sold out
                                </span>
                                <span v-else>
                                    {{
                                        form.processing
                                            ? 'Registering…'
                                            : 'Register'
                                    }}
                                </span>
                            </button>
                        </form>

                        <p class="mt-2 text-xs text-neutral-400">
                            By registering you agree to our Terms of Service and
                            Privacy Policy.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
