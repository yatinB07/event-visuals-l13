<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AvailabilityBadge from '@/components/events/AvailabilityBadge.vue';
import { formatEventTime, formatPrice } from '@/lib/formatEventTime';
import type { EventCard } from '@/types/event';

const props = defineProps<{
    event: EventCard;
    href?: string;
}>();

function pricePillClass(availability: string): string {
    if (availability === 'sold_out') {
        return 'bg-neutral-100 dark:bg-neutral-800 text-neutral-500 dark:text-neutral-400';
    }

    return 'bg-[#eef2ff] dark:bg-[#312e81]/30 text-[#4f46e5] dark:text-[#a5b4fc]';
}
</script>

<template>
    <component
        :is="props.href ? Link : 'div'"
        v-bind="props.href ? { href: props.href } : {}"
        :class="props.href ? 'block cursor-pointer' : ''"
    >
        <article
            class="ev-card group overflow-hidden rounded-2xl border border-transparent bg-white shadow-ev-card hover:border-[#c7d2fe]/50 hover:shadow-ev-card-hov dark:bg-[#171717] dark:hover:border-[#3730a3]/50"
        >
            <!-- Image -->
            <div
                class="relative h-44 w-full overflow-hidden bg-neutral-100 dark:bg-neutral-800"
            >
                <img
                    v-if="props.event.image_urls[0]"
                    :src="props.event.image_urls[0]"
                    :alt="props.event.title"
                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                    loading="lazy"
                />
                <div
                    v-else
                    class="flex h-full w-full items-center justify-center"
                >
                    <svg
                        class="h-10 w-10 text-neutral-300 dark:text-neutral-600"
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
                    v-if="props.event.availability !== 'available'"
                    class="absolute top-3 left-3"
                >
                    <AvailabilityBadge
                        :availability="props.event.availability"
                    />
                </div>

                <!-- Event type pill -->
                <span
                    v-if="props.event.type"
                    class="absolute top-3 right-3 rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-semibold text-neutral-700 capitalize shadow-sm backdrop-blur-sm dark:bg-[#171717]/90 dark:text-neutral-300"
                >
                    {{ props.event.type }}
                </span>
            </div>

            <div class="flex flex-col gap-2 p-4">
                <!-- Date -->
                <p class="text-xs font-medium text-neutral-400">
                    {{
                        formatEventTime(
                            props.event.starts_at,
                            props.event.timezone,
                            {
                                weekday: 'short',
                                month: 'short',
                                day: 'numeric',
                                hour: 'numeric',
                                minute: '2-digit',
                                timeZone: props.event.timezone,
                            },
                        )
                    }}
                </p>

                <!-- Title -->
                <h3
                    class="line-clamp-2 text-sm leading-snug font-semibold text-neutral-900 dark:text-white"
                >
                    {{ props.event.title }}
                </h3>

                <!-- Location -->
                <p
                    class="flex items-center gap-1 text-xs text-neutral-500 dark:text-neutral-400"
                >
                    <svg
                        class="h-3 w-3 shrink-0"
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
                    {{ props.event.location_label
                    }}{{
                        props.event.venue_name
                            ? ` · ${props.event.venue_name}`
                            : ''
                    }}
                </p>

                <!-- Price pill -->
                <div class="mt-1">
                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-semibold"
                        :class="pricePillClass(props.event.availability)"
                    >
                        {{
                            formatPrice(
                                props.event.min_price,
                                props.event.currency,
                            )
                        }}
                    </span>
                </div>
            </div>
        </article>
    </component>
</template>
