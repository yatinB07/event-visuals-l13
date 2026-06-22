<script setup lang="ts">
// Event Visuals brand mark — a simple calendar/pin composite
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground"
    >
        <!-- Custom "EV" monogram mark -->
        <svg
            class="size-5 fill-current text-white dark:text-black"
            viewBox="0 0 20 20"
            aria-hidden="true"
        >
            <!-- Calendar body -->
            <rect x="2" y="5" width="16" height="13" rx="2" fill="currentColor" opacity="0.9" />
            <!-- Calendar header band -->
            <rect x="2" y="5" width="16" height="4" rx="2" fill="currentColor" />
            <!-- Pin dot on top-left ring -->
            <rect x="5" y="3" width="2" height="4" rx="1" fill="currentColor" />
            <!-- Pin dot on top-right ring -->
            <rect x="13" y="3" width="2" height="4" rx="1" fill="currentColor" />
            <!-- "E" stroke hint (horizontal lines inside calendar) -->
            <rect x="5" y="12" width="5" height="1.5" rx="0.75" fill="white" opacity="0.85" />
            <rect x="5" y="14.5" width="3.5" height="1.5" rx="0.75" fill="white" opacity="0.85" />
        </svg>
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">Event Visuals</span>
    </div>
</template>
