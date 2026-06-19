import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import type { EventCard, EventFilters } from '@/types/event';

export function useEventListing(endpoint: string = '/events/data') {
    const rows = ref<EventCard[]>([]);
    const page = ref(0);
    const lastPage = ref<number | null>(null);
    const total = ref<number | null>(null);
    const loadedBytes = ref(0);
    const loadedMs = ref(0);
    const loading = ref(false);
    const hasLoadedOnce = ref(false);
    const sentinel = ref<HTMLElement | null>(null);
    let observer: IntersectionObserver | null = null;

    const hasMore = computed(() => lastPage.value === null || page.value < lastPage.value);

    const loadedSize = computed(() => {
        const kb = loadedBytes.value / 1024;
        return kb < 1024 ? `${kb.toFixed(1)} KB` : `${(kb / 1024).toFixed(2)} MB`;
    });

    const loadedSeconds = computed(() => (loadedMs.value / 1000).toFixed(1));

    async function loadMore(filters: Partial<EventFilters> = {}) {
        if (loading.value || !hasMore.value) return;
        loading.value = true;

        const params = new URLSearchParams({ page: String(page.value + 1) });
        if (filters.status) params.set('status', filters.status);
        if (filters.from) params.set('from', filters.from);
        if (filters.to) params.set('to', filters.to);
        if (filters.location) params.set('location', filters.location);

        try {
            const response = await fetch(`${endpoint}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            rows.value.push(...payload.data);
            page.value = payload.current_page;
            lastPage.value = payload.last_page;
            total.value = payload.total;
            if (payload.stats) {
                loadedBytes.value += payload.stats.bytes;
                loadedMs.value += payload.stats.ms;
            }
            hasLoadedOnce.value = true;
        } finally {
            loading.value = false;
        }
    }

    function reset(filters: Partial<EventFilters> = {}) {
        rows.value = [];
        page.value = 0;
        lastPage.value = null;
        total.value = null;
        loadedBytes.value = 0;
        loadedMs.value = 0;
        hasLoadedOnce.value = false;
        loadMore(filters);
    }

    function attachSentinel(filters: Partial<EventFilters>) {
        observer = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting) loadMore(filters);
            },
            { rootMargin: '400px' },
        );
        if (sentinel.value) observer.observe(sentinel.value);
    }

    onMounted(() => {
        // caller is expected to call reset() with filters after mounting
    });

    onBeforeUnmount(() => observer?.disconnect());

    return {
        rows,
        page,
        total,
        loading,
        hasLoadedOnce,
        hasMore,
        loadedSize,
        loadedSeconds,
        sentinel,
        loadMore,
        reset,
        attachSentinel,
    };
}
