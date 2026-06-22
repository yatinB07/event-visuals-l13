<script setup lang="ts">
import type { AvailabilityStatus } from '@/types/event';

defineProps<{
    availability: AvailabilityStatus;
}>();
</script>

<template>
    <span
        v-if="availability === 'sold_out'"
        class="inline-flex items-center rounded-full bg-rose-700 px-2.5 py-1 text-[10px] font-semibold tracking-wider text-rose-50 uppercase shadow-sm"
    >
        Sold out
    </span>
    <span
        v-else-if="availability === 'filling_fast'"
        class="inline-flex items-center rounded-full bg-amber-500 px-2.5 py-1 text-[10px] font-semibold tracking-wider text-amber-50 uppercase shadow-sm"
    >
        Filling fast
    </span>
</template>
