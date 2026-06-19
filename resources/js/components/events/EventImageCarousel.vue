<script setup lang="ts">
import { ref, computed } from 'vue';

const props = defineProps<{
    images: string[];
    title?: string;
}>();

const current = ref(0);

const hasPrev = computed(() => current.value > 0);
const hasNext = computed(() => current.value < props.images.length - 1);

function prev() {
    if (hasPrev.value) current.value--;
}
function next() {
    if (hasNext.value) current.value++;
}
</script>

<template>
    <div class="relative aspect-video w-full overflow-hidden rounded-t-xl bg-muted">
        <template v-if="images.length > 0">
            <img
                :src="images[current]"
                :alt="title ?? 'Event image'"
                class="h-full w-full object-cover transition-opacity duration-300"
                loading="lazy"
            />

            <div v-if="images.length > 1" class="absolute inset-x-0 bottom-2 flex justify-center gap-1">
                <span
                    v-for="(_, i) in images"
                    :key="i"
                    class="h-1.5 w-1.5 rounded-full transition-colors"
                    :class="i === current ? 'bg-white' : 'bg-white/40'"
                />
            </div>

            <button
                v-if="hasPrev"
                class="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-black/40 p-1 text-white transition hover:bg-black/60"
                aria-label="Previous image"
                @click.prevent="prev"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="15 18 9 12 15 6" />
                </svg>
            </button>

            <button
                v-if="hasNext"
                class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-black/40 p-1 text-white transition hover:bg-black/60"
                aria-label="Next image"
                @click.prevent="next"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="9 18 15 12 9 6" />
                </svg>
            </button>
        </template>

        <div v-else class="flex h-full items-center justify-center text-muted-foreground">
            <svg class="h-10 w-10 opacity-30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <rect x="3" y="3" width="18" height="18" rx="2" />
                <circle cx="8.5" cy="8.5" r="1.5" />
                <polyline points="21 15 16 10 5 21" />
            </svg>
        </div>
    </div>
</template>
