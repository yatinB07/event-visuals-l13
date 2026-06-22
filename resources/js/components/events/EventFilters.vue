<script setup lang="ts">
import { computed, nextTick, reactive, ref } from 'vue';
import type { EventFilters } from '@/types/event';

const props = defineProps<{
    locations: string[];
    types: string[];
    initial?: Partial<EventFilters>;
    /** Loaded event titles for client-side autocomplete suggestions */
    suggestionTitles?: string[];
    /** Whether a filter fetch is currently in-flight */
    loading?: boolean;
}>();

const emit = defineEmits<{
    apply: [filters: Omit<EventFilters, 'status'>];
}>();

// `status` is intentionally omitted from the public filter form — public
// scoping (published / sold_out only) is enforced server-side.
const form = reactive<Omit<EventFilters, 'status'>>({
    search: props.initial?.search ?? '',
    from: props.initial?.from ?? '',
    to: props.initial?.to ?? '',
    location: props.initial?.location ?? '',
    type: props.initial?.type ?? '',
});

// ── Autocomplete ──────────────────────────────────────────────────────────────
const showSuggestions = ref(false);
const highlightedIndex = ref(-1);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

const suggestions = computed<string[]>(() => {
    const q = form.search?.trim().toLowerCase() ?? '';

    if (!q || !props.suggestionTitles?.length) {
return [];
}

    const seen = new Set<string>();
    const out: string[] = [];

    for (const title of props.suggestionTitles) {
        const lower = title.toLowerCase();

        if (lower.includes(q) && !seen.has(lower)) {
            seen.add(lower);
            out.push(title);

            if (out.length >= 6) {
break;
}
        }
    }

    return out;
});

function onSearchInput() {
    highlightedIndex.value = -1;

    if (debounceTimer !== null) {
clearTimeout(debounceTimer);
}

    // Debounced: refresh suggestions AND apply the search server-side (live).
    debounceTimer = setTimeout(() => {
        showSuggestions.value = suggestions.value.length > 0;
        emitFilters();
    }, 300);
}

function selectSuggestion(title: string) {
    form.search = title;
    showSuggestions.value = false;
    highlightedIndex.value = -1;
    apply();
}

function onSearchKeydown(e: KeyboardEvent) {
    if (!showSuggestions.value || !suggestions.value.length) {
return;
}

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        highlightedIndex.value = Math.min(
            highlightedIndex.value + 1,
            suggestions.value.length - 1,
        );
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        highlightedIndex.value = Math.max(highlightedIndex.value - 1, -1);
    } else if (e.key === 'Enter' && highlightedIndex.value >= 0) {
        e.preventDefault();
        selectSuggestion(suggestions.value[highlightedIndex.value]);
    } else if (e.key === 'Escape') {
        showSuggestions.value = false;
        highlightedIndex.value = -1;
    }
}

function onSearchBlur() {
    // Delay so click on suggestion fires first
    setTimeout(() => {
        showSuggestions.value = false;
        highlightedIndex.value = -1;
    }, 150);
}

// ── Apply / Reset ─────────────────────────────────────────────────────────────
function emitFilters() {
    emit('apply', { ...form });
}

function apply() {
    showSuggestions.value = false;
    emitFilters();
}

function reset() {
    form.search = '';
    form.from = '';
    form.to = '';
    form.location = '';
    form.type = '';
    showSuggestions.value = false;
    nextTick(() => apply());
}
</script>

<template>
    <form
        class="flex flex-wrap items-end gap-3 rounded-2xl border border-neutral-200/70 bg-white p-4 shadow-ev-card dark:border-neutral-800 dark:bg-[#171717]"
        @submit.prevent="apply"
    >
        <!-- Search with autocomplete -->
        <div class="relative flex min-w-[180px] flex-1 flex-col gap-1.5">
            <label
                class="text-xs font-medium text-neutral-500 dark:text-neutral-400"
                for="ef-search"
                >Search</label
            >
            <div class="relative">
                <svg
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                    viewBox="0 0 20 20"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true"
                >
                    <circle cx="8.5" cy="8.5" r="5.5" />
                    <path d="M17 17l-3.5-3.5" stroke-linecap="round" />
                </svg>
                <input
                    id="ef-search"
                    v-model="form.search"
                    type="text"
                    placeholder="Search events…"
                    autocomplete="off"
                    aria-autocomplete="list"
                    :aria-expanded="showSuggestions"
                    aria-controls="ef-suggestions"
                    class="luma-input w-full rounded-xl border border-neutral-200 bg-neutral-50 py-2 pr-3 pl-9 text-sm text-neutral-900 placeholder:text-neutral-400 dark:border-neutral-700 dark:bg-[#0f0f0f] dark:text-neutral-100 dark:placeholder:text-neutral-600"
                    @input="onSearchInput"
                    @keydown="onSearchKeydown"
                    @focus="onSearchInput"
                    @blur="onSearchBlur"
                />

                <!-- Suggestion dropdown -->
                <ul
                    v-if="showSuggestions && suggestions.length"
                    id="ef-suggestions"
                    role="listbox"
                    class="absolute top-full left-0 z-50 mt-1 w-full overflow-hidden rounded-xl border border-neutral-200 bg-white py-1 shadow-lg dark:border-neutral-700 dark:bg-[#1a1a1a]"
                >
                    <li
                        v-for="(title, idx) in suggestions"
                        :key="title"
                        role="option"
                        :aria-selected="highlightedIndex === idx"
                        class="flex cursor-pointer items-center gap-2 px-3 py-2 text-sm text-neutral-800 transition-colors dark:text-neutral-200"
                        :class="
                            highlightedIndex === idx
                                ? 'bg-[#eef2ff] text-[#4338ca] dark:bg-[#312e81]/30 dark:text-[#a5b4fc]'
                                : 'hover:bg-neutral-50 dark:hover:bg-neutral-800'
                        "
                        @mousedown.prevent="selectSuggestion(title)"
                    >
                        <!-- Search icon inside suggestion -->
                        <svg
                            class="h-3 w-3 shrink-0 text-neutral-400"
                            viewBox="0 0 20 20"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >
                            <circle cx="8.5" cy="8.5" r="5.5" />
                            <path d="M17 17l-3.5-3.5" stroke-linecap="round" />
                        </svg>
                        <span class="line-clamp-1">{{ title }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Type -->
        <div class="flex min-w-[150px] flex-col gap-1.5">
            <label
                class="text-xs font-medium text-neutral-500 dark:text-neutral-400"
                for="ef-type"
                >Type</label
            >
            <select
                id="ef-type"
                v-model="form.type"
                class="luma-input w-full cursor-pointer appearance-none rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-[#0f0f0f] dark:text-neutral-100"
                @change="apply"
            >
                <option value="">All types</option>
                <option v-for="t in types" :key="t" :value="t">
                    {{ t.charAt(0).toUpperCase() + t.slice(1) }}
                </option>
            </select>
        </div>

        <!-- Location -->
        <div class="flex min-w-[150px] flex-col gap-1.5">
            <label
                class="text-xs font-medium text-neutral-500 dark:text-neutral-400"
                for="ef-location"
                >Location</label
            >
            <select
                id="ef-location"
                v-model="form.location"
                class="luma-input w-full cursor-pointer appearance-none rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-[#0f0f0f] dark:text-neutral-100"
                @change="apply"
            >
                <option value="">All cities</option>
                <option v-for="loc in locations" :key="loc" :value="loc">
                    {{ loc }}
                </option>
            </select>
        </div>

        <!-- From -->
        <div class="flex min-w-[140px] flex-col gap-1.5">
            <label
                class="text-xs font-medium text-neutral-500 dark:text-neutral-400"
                for="ef-from"
                >From</label
            >
            <input
                id="ef-from"
                v-model="form.from"
                type="date"
                class="luma-input w-full rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-[#0f0f0f] dark:text-neutral-100"
                @change="apply"
            />
        </div>

        <!-- To -->
        <div class="flex min-w-[140px] flex-col gap-1.5">
            <label
                class="text-xs font-medium text-neutral-500 dark:text-neutral-400"
                for="ef-to"
                >To</label
            >
            <input
                id="ef-to"
                v-model="form.to"
                type="date"
                class="luma-input w-full rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-[#0f0f0f] dark:text-neutral-100"
                @change="apply"
            />
        </div>

        <!-- Actions — filters auto-apply on change; Reset clears them -->
        <div class="flex items-center gap-2">
            <span
                v-if="loading"
                class="inline-flex items-center gap-1.5 text-xs font-medium text-[#6366f1]"
                role="status"
                aria-live="polite"
            >
                <span
                    class="block h-3 w-3 animate-spin rounded-full border-2 border-[#6366f1]/30 border-t-[#6366f1]"
                    aria-hidden="true"
                />
                Filtering…
            </span>
            <button
                type="button"
                :disabled="loading"
                class="rounded-full border border-neutral-200 px-4 py-2 text-xs font-medium text-neutral-600 transition-colors hover:border-[#818cf8] hover:text-[#6366f1] disabled:cursor-not-allowed disabled:opacity-60 dark:border-neutral-700 dark:text-neutral-400"
                @click="reset"
            >
                Reset
            </button>
        </div>
    </form>
</template>
