<script setup lang="ts">
import { computed } from 'vue';
import type { AvailabilityStatus } from '@/types/event';

const props = defineProps<{
    attendeesCount: number;
    capacity: number | null;
    availability?: AvailabilityStatus;
}>();

const hasCapacity = computed(
    () => props.capacity !== null && props.capacity > 0,
);

const isSoldOut = computed(() => props.availability === 'sold_out');

const percentage = computed(() => {
    // A sold-out event is, by definition, full — show a full bar even when the
    // explicit status was set before reaching capacity (avoids a "0% · Sold out"
    // contradiction).
    if (isSoldOut.value) {
        return 100;
    }

    if (!hasCapacity.value || !props.capacity) {
        return 0;
    }

    return Math.min(
        100,
        Math.round((props.attendeesCount / props.capacity) * 100),
    );
});

const label = computed(() => {
    if (isSoldOut.value) {
        return 'Sold out';
    }

    if (hasCapacity.value) {
        return `${props.attendeesCount.toLocaleString()} / ${props.capacity!.toLocaleString()} going`;
    }

    return `${props.attendeesCount.toLocaleString()} going`;
});

const barClass = computed(() => {
    if (props.availability === 'sold_out') {
        return 'bg-rose-500';
    }

    if (props.availability === 'filling_fast') {
        return 'bg-amber-500';
    }

    return 'bg-[#6366f1]';
});
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <div class="flex items-center justify-between gap-2">
            <span
                class="text-xs font-medium text-neutral-500 dark:text-neutral-400"
            >
                {{ label }}
            </span>
            <span
                v-if="hasCapacity && !isSoldOut"
                class="text-[10px] font-semibold text-neutral-400"
            >
                {{ percentage }}%
            </span>
        </div>
        <div
            v-if="hasCapacity || isSoldOut"
            class="h-1.5 w-full overflow-hidden rounded-full bg-neutral-200 dark:bg-neutral-700"
            role="progressbar"
            :aria-valuenow="attendeesCount"
            :aria-valuemax="capacity ?? undefined"
            aria-valuemin="0"
        >
            <div
                class="h-full rounded-full transition-all duration-500"
                :class="barClass"
                :style="{ width: `${percentage}%` }"
            />
        </div>
    </div>
</template>
