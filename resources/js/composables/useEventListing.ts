import { computed, onBeforeUnmount, ref } from 'vue';
import type { EventCard, EventFilters } from '@/types/event';

export function useEventListing(endpoint: string = '/events/data') {
    const rows = ref<EventCard[]>([]);
    const page = ref(0);
    const lastPage = ref<number | null>(null);
    const total = ref<number | null>(null);
    const loadedBytes = ref(0);
    const loadedMs = ref(0);
    const loading = ref(false);
    // True only while a filter-change / initial reset fetch is in-flight
    const loadingFilter = ref(false);
    const hasLoadedOnce = ref(false);
    const sentinel = ref<HTMLElement | null>(null);
    let observer: IntersectionObserver | null = null;

    // Request token — incremented on every reset() so in-flight responses from
    // a superseded request are silently discarded instead of overwriting state.
    let requestToken = 0;
    // AbortController for the currently in-flight fetch, if any.
    let currentController: AbortController | null = null;

    const hasMore = computed(
        () => lastPage.value === null || page.value < lastPage.value,
    );

    const loadedSize = computed(() => {
        const kb = loadedBytes.value / 1024;

        return kb < 1024
            ? `${kb.toFixed(1)} KB`
            : `${(kb / 1024).toFixed(2)} MB`;
    });

    const loadedSeconds = computed(() => (loadedMs.value / 1000).toFixed(1));

    async function loadMore(filters: Partial<EventFilters> = {}) {
        // Capture token at call time so we can detect supersession.
        const token = requestToken;

        // If a load is already in progress for this same token sequence,
        // skip (infinite-scroll guard). But do NOT skip when this is a reset
        // call (page is already 0 from reset(), so hasMore is true).
        if (loading.value || !hasMore.value) {
            return;
        }

        loading.value = true;

        // Abort any prior in-flight request and start a new one.
        currentController?.abort();
        const controller = new AbortController();
        currentController = controller;

        const params = new URLSearchParams({ page: String(page.value + 1) });

        if (filters.from) {
            params.set('from', filters.from);
        }

        if (filters.to) {
            params.set('to', filters.to);
        }

        if (filters.location) {
            params.set('location', filters.location);
        }

        if (filters.type) {
            params.set('type', filters.type);
        }

        if (filters.search) {
            params.set('search', filters.search);
        }

        try {
            const response = await fetch(`${endpoint}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });

            // If a newer reset() has fired since we started, discard this response.
            if (token !== requestToken) {
                return;
            }

            const payload = await response.json();

            // Check again after await (another reset could have fired).
            if (token !== requestToken) {
                return;
            }

            rows.value.push(...payload.data);
            page.value = payload.current_page;
            lastPage.value = payload.last_page;
            total.value = payload.total;

            if (payload.stats) {
                loadedBytes.value += payload.stats.bytes;
                loadedMs.value += payload.stats.ms;
            }

            hasLoadedOnce.value = true;
        } catch (err) {
            // Ignore abort errors from superseded requests; re-throw others.
            if (err instanceof DOMException && err.name === 'AbortError') {
                return;
            }

            throw err;
        } finally {
            // Only clear loading flags if this response still owns the token.
            if (token === requestToken) {
                loading.value = false;
                loadingFilter.value = false;
            }
        }
    }

    function reset(filters: Partial<EventFilters> = {}) {
        // Abort any in-flight fetch immediately.
        currentController?.abort();
        currentController = null;

        // Bump token so any response that arrives after this reset is discarded.
        requestToken++;

        rows.value = [];
        page.value = 0;
        lastPage.value = null;
        total.value = null;
        loadedBytes.value = 0;
        loadedMs.value = 0;
        hasLoadedOnce.value = false;
        loadingFilter.value = true;
        // Clear loading flag so loadMore's guard doesn't block the fresh fetch.
        loading.value = false;
        loadMore(filters);
    }

    function attachSentinel(filters: Partial<EventFilters>) {
        // Disconnect any previous observer before attaching a new one
        observer?.disconnect();

        observer = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting) {
                    loadMore(filters);
                }
            },
            { rootMargin: '400px' },
        );

        if (sentinel.value) {
            observer.observe(sentinel.value);
        }
    }

    onBeforeUnmount(() => {
        observer?.disconnect();
        currentController?.abort();
    });

    return {
        rows,
        page,
        total,
        loading,
        loadingFilter,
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
