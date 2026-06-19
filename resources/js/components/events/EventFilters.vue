<script setup lang="ts">
import { reactive, watch } from 'vue';
import { Button } from '@/components/ui/button';
import type { EventFilters } from '@/types/event';

const props = defineProps<{
    statuses: string[];
    locations: string[];
    initial?: Partial<EventFilters>;
}>();

const emit = defineEmits<{
    apply: [filters: EventFilters];
}>();

const form = reactive<EventFilters>({
    status: props.initial?.status ?? '',
    from: props.initial?.from ?? '',
    to: props.initial?.to ?? '',
    location: props.initial?.location ?? '',
});

function apply() {
    emit('apply', { ...form });
}

function reset() {
    form.status = '';
    form.from = '';
    form.to = '';
    form.location = '';
    apply();
}
</script>

<template>
    <form class="flex flex-wrap items-end gap-3" @submit.prevent="apply">
        <div class="flex flex-col gap-1">
            <label class="text-xs font-medium text-muted-foreground" for="ef-status">Status</label>
            <select
                id="ef-status"
                v-model="form.status"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
            >
                <option value="">All statuses</option>
                <option v-for="s in statuses" :key="s" :value="s">{{ s.replace('_', ' ') }}</option>
            </select>
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-medium text-muted-foreground" for="ef-location">City</label>
            <select
                id="ef-location"
                v-model="form.location"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
            >
                <option value="">All cities</option>
                <option v-for="loc in locations" :key="loc" :value="loc">{{ loc }}</option>
            </select>
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-medium text-muted-foreground" for="ef-from">From</label>
            <input
                id="ef-from"
                v-model="form.from"
                type="date"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
            />
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-xs font-medium text-muted-foreground" for="ef-to">To</label>
            <input
                id="ef-to"
                v-model="form.to"
                type="date"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
            />
        </div>

        <Button type="submit" size="sm">Filter</Button>
        <Button type="button" variant="ghost" size="sm" @click="reset">Reset</Button>
    </form>
</template>
