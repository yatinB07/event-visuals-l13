<script setup lang="ts">
import { computed, ref } from 'vue';

const props = defineProps<{
    images: string[];
    title?: string;
    /** When true renders with h-44 (card mode); false = h-64 sm:h-80 (hero mode) */
    hero?: boolean;
}>();

const current = ref(0);

const hasPrev = computed(() => current.value > 0);
const hasNext = computed(() => current.value < props.images.length - 1);

function prev() {
    if (hasPrev.value) {
        current.value--;
    }
}
function next() {
    if (hasNext.value) {
        current.value++;
    }
}
</script>

<template>
    <div
        class="relative w-full overflow-hidden rounded-t-2xl bg-neutral-100 dark:bg-neutral-800"
        :class="hero ? 'h-64 sm:h-80' : 'h-44'"
    >
        <template v-if="images.length > 0">
            <img
                :src="images[current]"
                :alt="title ?? 'Event image'"
                class="block h-full w-full object-cover transition-opacity duration-300"
                loading="lazy"
            />

            <!-- Carousel dots bottom-center -->
            <div
                v-if="images.length > 1"
                class="absolute inset-x-0 bottom-2.5 flex justify-center gap-1"
            >
                <span
                    v-for="(_, i) in images"
                    :key="i"
                    class="h-1.5 w-1.5 rounded-full transition-colors"
                    :class="
                        i === current
                            ? 'bg-white opacity-90'
                            : 'bg-white opacity-40'
                    "
                />
            </div>

            <!-- Prev button -->
            <button
                v-if="hasPrev"
                class="absolute top-1/2 left-2 -translate-y-1/2 rounded-full bg-black/40 p-1 text-white backdrop-blur-sm transition hover:bg-black/60"
                aria-label="Previous image"
                @click.prevent="prev"
            >
                <svg
                    class="h-4 w-4"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <polyline points="15 18 9 12 15 6" />
                </svg>
            </button>

            <!-- Next button -->
            <button
                v-if="hasNext"
                class="absolute top-1/2 right-2 -translate-y-1/2 rounded-full bg-black/40 p-1 text-white backdrop-blur-sm transition hover:bg-black/60"
                aria-label="Next image"
                @click.prevent="next"
            >
                <svg
                    class="h-4 w-4"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <polyline points="9 18 15 12 9 6" />
                </svg>
            </button>
        </template>

        <!-- Placeholder when no images -->
        <div
            v-else
            class="flex h-full items-center justify-center text-neutral-300 dark:text-neutral-600"
        >
            <svg
                class="h-10 w-10 opacity-40"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.5"
            >
                <rect x="3" y="3" width="18" height="18" rx="2" />
                <circle cx="8.5" cy="8.5" r="1.5" />
                <polyline points="21 15 16 10 5 21" />
            </svg>
        </div>
    </div>
</template>
