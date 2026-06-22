<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import AvailabilityBadge from '@/components/events/AvailabilityBadge.vue';
import CapacityBar from '@/components/events/CapacityBar.vue';
import RegisterInterestForm from '@/components/events/RegisterInterestForm.vue';
import { formatEventTime, formatPrice } from '@/lib/formatEventTime';
import type { EventCard } from '@/types/event';

defineProps<{
    event: EventCard;
}>();

const emit = defineEmits<{
    close: [];
}>();

// Track registration success so we can surface a confirmation message and
// move focus back naturally. Cleared when the panel receives a new event.
const registrationSuccess = ref(false);

function onRegistered() {
    registrationSuccess.value = true;
}

// ── Accessibility: focus management ──────────────────────────────────────────
const panelEl = ref<HTMLDivElement | null>(null);
// Remember which element had focus before the panel opened so we can restore it.
const previousFocus = ref<HTMLElement | null>(null);

function handleKeydown(e: KeyboardEvent) {
    if (e.key === 'Escape') {
        e.preventDefault();
        emit('close');
    }
}

onMounted(async () => {
    // Capture the element that triggered the panel open.
    previousFocus.value = document.activeElement as HTMLElement | null;

    // Wait for the DOM to be fully painted, then move focus into the panel.
    await nextTick();
    // Focus the close button (first focusable control in the panel header).
    const firstFocusable = panelEl.value?.querySelector<HTMLElement>(
        'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])',
    );
    firstFocusable?.focus();

    document.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleKeydown);
    // Restore focus to the element that was active before the panel opened.
    previousFocus.value?.focus();
});
</script>

<template>
    <div
        ref="panelEl"
        class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col bg-white shadow-ev-panel dark:bg-[#171717]"
        role="dialog"
        aria-modal="true"
        aria-label="Event details"
    >
        <!-- ── Header ── -->
        <div
            class="flex shrink-0 items-center justify-between border-b border-neutral-100 px-4 py-3 dark:border-neutral-800"
        >
            <h2 class="text-sm font-semibold text-neutral-900 dark:text-white">
                Event Details
            </h2>
            <button
                class="flex h-7 w-7 items-center justify-center rounded-xl text-neutral-400 transition-colors hover:bg-neutral-100 dark:hover:bg-neutral-800"
                aria-label="Close"
                @click="emit('close')"
            >
                <svg
                    class="h-4 w-4"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                >
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>

        <!-- ── Hero image (compact) ── -->
        <div class="relative shrink-0">
            <div
                class="relative h-36 w-full overflow-hidden bg-neutral-100 dark:bg-neutral-800"
            >
                <img
                    v-if="event.image_urls.length"
                    :src="event.image_urls[0]"
                    :alt="event.title"
                    class="h-full w-full object-cover"
                    loading="eager"
                />
                <div
                    v-else
                    class="flex h-full w-full items-center justify-center text-neutral-300 dark:text-neutral-600"
                >
                    <svg
                        class="h-8 w-8 opacity-40"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                        aria-hidden="true"
                    >
                        <rect x="3" y="3" width="18" height="18" rx="2" />
                        <circle cx="8.5" cy="8.5" r="1.5" />
                        <polyline points="21 15 16 10 5 21" />
                    </svg>
                </div>

                <!-- Availability badge overlay -->
                <div
                    v-if="event.availability !== 'available'"
                    class="absolute top-3 left-3"
                >
                    <AvailabilityBadge :availability="event.availability" />
                </div>
            </div>
        </div>

        <!-- ── Scrollable body (fills remaining height) ── -->
        <div class="flex min-h-0 flex-1 flex-col gap-3 overflow-x-hidden overflow-y-auto p-4">
            <!-- Title + type -->
            <div class="flex items-start gap-2">
                <h3
                    class="flex-1 text-base leading-snug font-bold tracking-tight text-neutral-900 dark:text-white"
                >
                    {{ event.title }}
                </h3>
                <span
                    v-if="event.type"
                    class="mt-0.5 shrink-0 rounded-full bg-[#eef2ff] px-2 py-0.5 text-[10px] font-semibold text-[#4338ca] capitalize dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                >
                    {{ event.type }}
                </span>
            </div>

            <!-- Description (clamped) -->
            <p
                class="line-clamp-2 text-xs leading-relaxed text-neutral-500 dark:text-neutral-400"
            >
                {{ event.description }}
            </p>

            <!-- Compact details grid (2-col) -->
            <div
                class="grid grid-cols-2 gap-x-4 gap-y-2.5 rounded-xl border border-neutral-100 bg-neutral-50 px-3 py-3 dark:border-neutral-800 dark:bg-[#111]"
            >
                <div>
                    <p
                        class="mb-0.5 text-[9px] font-semibold tracking-widest text-neutral-400 uppercase"
                    >
                        Date
                    </p>
                    <p
                        class="text-xs font-medium text-neutral-800 dark:text-neutral-200"
                    >
                        {{ formatEventTime(event.starts_at, event.timezone) }}
                    </p>
                </div>
                <div>
                    <p
                        class="mb-0.5 text-[9px] font-semibold tracking-widest text-neutral-400 uppercase"
                    >
                        Price
                    </p>
                    <p
                        class="text-xs font-semibold text-[#4f46e5] dark:text-[#a5b4fc]"
                    >
                        {{ formatPrice(event.min_price, event.currency) }}
                    </p>
                </div>
                <div>
                    <p
                        class="mb-0.5 text-[9px] font-semibold tracking-widest text-neutral-400 uppercase"
                    >
                        Location
                    </p>
                    <p
                        class="text-xs font-medium text-neutral-800 dark:text-neutral-200"
                    >
                        {{ event.location_label }}
                    </p>
                </div>
                <div>
                    <p
                        class="mb-0.5 text-[9px] font-semibold tracking-widest text-neutral-400 uppercase"
                    >
                        Venue
                    </p>
                    <p
                        class="text-xs font-medium text-neutral-800 dark:text-neutral-200"
                    >
                        {{ event.venue_name }}
                    </p>
                </div>
            </div>

            <!-- Capacity bar -->
            <CapacityBar
                :attendees-count="event.attendees_count"
                :capacity="event.capacity"
                :availability="event.availability"
            />

            <!-- Tags (compact, max 3 shown) -->
            <div v-if="event.tags.length" class="flex flex-wrap gap-1.5">
                <span
                    v-for="tag in event.tags.slice(0, 5)"
                    :key="tag"
                    class="rounded-full border border-[#c7d2fe] bg-[#eef2ff] px-2.5 py-1 text-[10px] font-medium text-[#4338ca] dark:border-[#3730a3]/50 dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                    >{{ tag }}</span
                >
            </div>

            <!-- Registration success banner -->
            <div
                v-if="registrationSuccess"
                role="status"
                aria-live="polite"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300"
            >
                You're on the list! We'll send you a confirmation shortly.
            </div>

            <!-- Register form (compact inline) — hidden once success -->
            <RegisterInterestForm
                v-if="!registrationSuccess"
                :event-id="event.id"
                @success="onRegistered"
            />

            <!-- Deep link to full detail page -->
            <Link
                :href="`/events/${event.id}`"
                class="flex w-full items-center justify-center gap-2 rounded-xl border border-[#c7d2fe] bg-[#eef2ff] px-4 py-2 text-xs font-semibold text-[#4338ca] transition-colors hover:bg-[#e0e7ff] dark:border-[#3730a3]/50 dark:bg-[#312e81]/20 dark:text-[#a5b4fc] dark:hover:bg-[#312e81]/40"
            >
                <svg
                    class="h-3.5 w-3.5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                >
                    <path
                        d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"
                    />
                    <polyline points="15 3 21 3 21 9" />
                    <line x1="10" y1="14" x2="21" y2="3" />
                </svg>
                View full details
            </Link>
        </div>
    </div>
</template>
