<script setup lang="ts">
import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster/dist/MarkerCluster.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';

import L from 'leaflet';
import 'leaflet.markercluster';

import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { formatEventTime, formatPrice } from '@/lib/formatEventTime';
import type { EventFilters } from '@/types/event';

// Fix Leaflet default icon paths broken by bundlers
delete (L.Icon.Default.prototype as Record<string, unknown>)._getIconUrl;
L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
});

export interface MapMarker {
    id: string;
    title: string;
    latitude: number;
    longitude: number;
    status: string;
    availability: string;
    type: string;
    location_label: string;
    starts_at: number;
    timezone: string;
    min_price: number | null;
    currency: string;
    image_url: string | null;
}

const props = defineProps<{
    filters: Partial<EventFilters>;
    tileUrl?: string;
    attribution?: string;
}>();

const emit = defineEmits<{
    openEvent: [id: string];
}>();

const mapEl = ref<HTMLDivElement | null>(null);
let map: L.Map | null = null;
let clusterGroup: L.MarkerClusterGroup | null = null;
let viewportDebounce: ReturnType<typeof setTimeout> | null = null;

// Separate loading states so the top bar only shows on filter-change fetches
const loading = ref(false);
const loadingFilter = ref(false);
const markerCount = ref(0);

// Default view state so we can reset to it
const DEFAULT_CENTER: [number, number] = [20, 0];
const DEFAULT_ZOOM = 3;

function resetView() {
    if (!map) {
        return;
    }

    map.setView(DEFAULT_CENTER, DEFAULT_ZOOM);
    // moveend will fire and trigger fetchViewport automatically
}

const DEFAULT_TILE = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const DEFAULT_ATTRIBUTION = '&copy; OpenStreetMap contributors';

/** Escape HTML special chars to prevent markup injection in popup content. */
function escapeHtml(str: string): string {
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function buildPopupHtml(m: MapMarker): string {
    const safeTitle = escapeHtml(m.title);
    const imgHtml = m.image_url
        ? `<img src="${escapeHtml(m.image_url)}" alt="${safeTitle}" style="width:100%;height:120px;object-fit:cover;border-radius:8px 8px 0 0;" loading="lazy" />`
        : '';

    let availabilityBadge = '';

    if (m.availability === 'sold_out') {
        availabilityBadge = `<span style="display:inline-block;background:#be123c;color:#fff1f2;font-size:10px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;border-radius:9999px;padding:2px 8px;margin-bottom:4px;">Sold out</span>`;
    } else if (m.availability === 'filling_fast') {
        availabilityBadge = `<span style="display:inline-block;background:#f59e0b;color:#fffbeb;font-size:10px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;border-radius:9999px;padding:2px 8px;margin-bottom:4px;">Filling fast</span>`;
    }

    const typePill = m.type
        ? `<span style="display:inline-block;background:#eef2ff;color:#4338ca;font-size:10px;font-weight:600;border-radius:9999px;padding:2px 8px;margin-left:4px;text-transform:capitalize;">${escapeHtml(m.type)}</span>`
        : '';

    const date = formatEventTime(m.starts_at, m.timezone, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZone: m.timezone,
    });

    const price = formatPrice(m.min_price, m.currency);
    const safeId = escapeHtml(m.id);

    return `
<div style="width:220px;font-family:system-ui,sans-serif;border-radius:8px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.15);">
  ${imgHtml}
  <div style="padding:10px 12px 12px;">
    <div style="margin-bottom:4px;">${availabilityBadge}${typePill}</div>
    <p style="margin:0 0 3px;font-size:13px;font-weight:600;line-height:1.3;color:#171717;">${safeTitle}</p>
    <p style="margin:0 0 2px;font-size:11px;color:#737373;">${date}</p>
    <p style="margin:0 0 6px;font-size:11px;color:#737373;">${escapeHtml(m.location_label)}</p>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
      <span style="font-size:12px;font-weight:600;color:#4f46e5;">${price}</span>
      <div style="display:flex;gap:4px;">
        <button
          data-ev-id="${safeId}"
          style="background:#6366f1;color:#fff;border:none;border-radius:9999px;padding:4px 10px;font-size:11px;font-weight:600;cursor:pointer;"
        >Details</button>
        <a
          href="/events/${safeId}"
          style="display:inline-block;background:transparent;color:#6366f1;border:1px solid #6366f1;border-radius:9999px;padding:3px 10px;font-size:11px;font-weight:600;text-decoration:none;cursor:pointer;"
        >View page</a>
      </div>
    </div>
  </div>
</div>`;
}

function addMarkersToCluster(markers: MapMarker[]) {
    if (!clusterGroup) {
        return;
    }

    clusterGroup.clearLayers();

    for (const m of markers) {
        const marker = L.marker([m.latitude, m.longitude]);
        const popup = L.popup({ maxWidth: 240, minWidth: 220 }).setContent(
            buildPopupHtml(m),
        );
        marker.bindPopup(popup);

        // Use event delegation on the popup container so the listener is only
        // ever bound once per popup-open, not accumulated on re-opens.
        let popupClickHandler: ((e: MouseEvent) => void) | null = null;

        marker.on('popupopen', (ev) => {
            const container = ev.popup.getElement();

            if (!container) {
return;
}

            // Remove any prior handler before adding a new one (safety net for
            // cases where popupclose was missed).
            if (popupClickHandler) {
                container.removeEventListener('click', popupClickHandler);
            }

            popupClickHandler = (e: MouseEvent) => {
                const target = e.target as HTMLElement;
                const btn = target.closest<HTMLButtonElement>('[data-ev-id]');

                if (btn) {
                    e.preventDefault();
                    emit('openEvent', btn.dataset.evId!);
                }
            };

            container.addEventListener('click', popupClickHandler);
        });

        marker.on('popupclose', (ev) => {
            const container = ev.popup.getElement();

            if (container && popupClickHandler) {
                container.removeEventListener('click', popupClickHandler);
                popupClickHandler = null;
            }
        });

        clusterGroup.addLayer(marker);
    }
}

// ── Request token — prevents out-of-order responses from overwriting markers ──
let viewportToken = 0;
let filterToken = 0;
let viewportController: AbortController | null = null;
let filterController: AbortController | null = null;

// Apply the active listing filters (search/type/location/date) to a map-data
// request. Shared by the viewport and filter fetches so the map respects the
// SAME filters as the grid/timeline views (search was previously missing here).
function applyFilterParams(params: URLSearchParams): void {
    if (props.filters.search) {
        params.set('search', props.filters.search);
    }

    if (props.filters.type) {
        params.set('type', props.filters.type);
    }

    if (props.filters.location) {
        params.set('location', props.filters.location);
    }

    if (props.filters.from) {
        params.set('from', props.filters.from);
    }

    if (props.filters.to) {
        params.set('to', props.filters.to);
    }
}

// ── Viewport fetch (pan/zoom) ─────────────────────────────────────────────────
// Sends bbox params so the backend scopes to the current view.
async function fetchViewport() {
    if (!map) {
        return;
    }

    viewportController?.abort();
    const controller = new AbortController();
    viewportController = controller;
    const token = ++viewportToken;

    loading.value = true;

    try {
        const bounds = map.getBounds();
        const params = new URLSearchParams();
        params.set('minLat', String(bounds.getSouth()));
        params.set('maxLat', String(bounds.getNorth()));
        params.set('minLng', String(bounds.getWest()));
        params.set('maxLng', String(bounds.getEast()));

        applyFilterParams(params);

        const res = await fetch(`/events/map-data?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });

        if (token !== viewportToken) {
return;
}

        const payload: { data: MapMarker[]; count: number } = await res.json();

        if (token !== viewportToken) {
return;
}

        addMarkersToCluster(payload.data);
        markerCount.value = payload.count;
    } catch (err) {
        if (err instanceof DOMException && err.name === 'AbortError') {
return;
}

        throw err;
    } finally {
        if (token === viewportToken) {
            loading.value = false;
        }
    }
}

function scheduleViewportFetch() {
    if (viewportDebounce !== null) {
        clearTimeout(viewportDebounce);
    }

    viewportDebounce = setTimeout(fetchViewport, 400);
}

// ── Filter-change fetch (global, no bbox) ─────────────────────────────────────
// Fetches ALL matching markers (up to 500) without bbox so we can fitBounds.
async function fetchAndFitFilters() {
    if (!map) {
        return;
    }

    filterController?.abort();
    const controller = new AbortController();
    filterController = controller;
    const token = ++filterToken;

    loadingFilter.value = true;

    try {
        const params = new URLSearchParams();

        applyFilterParams(params);

        const res = await fetch(`/events/map-data?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });

        if (token !== filterToken) {
return;
}

        const payload: { data: MapMarker[]; count: number } = await res.json();

        if (token !== filterToken) {
return;
}

        addMarkersToCluster(payload.data);
        markerCount.value = payload.count;

        if (payload.data.length > 0 && map) {
            // Build a bounds from all returned markers and fit to them.
            // Suppress viewport refetch triggered by the fitBounds animation.
            const latlngs = payload.data.map(
                (m) => [m.latitude, m.longitude] as L.LatLngTuple,
            );
            const bounds = L.latLngBounds(latlngs);

            suppressViewport = true;
            map.fitBounds(bounds, { padding: [60, 60], maxZoom: 13 });

            // Re-enable on the next moveend that follows the programmatic
            // fitBounds, rather than relying on a fixed timer.
            map.once('moveend', () => {
                suppressViewport = false;
            });
        }
        // If zero results: keep current view, markers already cleared above
    } catch (err) {
        if (err instanceof DOMException && err.name === 'AbortError') {
return;
}

        throw err;
    } finally {
        if (token === filterToken) {
            loadingFilter.value = false;
        }
    }
}

// Flag to stop the moveend/zoomend handler from firing during programmatic fitBounds
let suppressViewport = false;

// Timer used in suppressViewport — kept so we can clear it on unmount (P1-3)
const suppressTimer: ReturnType<typeof setTimeout> | null = null;

function onViewportChange() {
    if (suppressViewport) {
        return;
    }

    scheduleViewportFetch();
}

onMounted(() => {
    if (!mapEl.value) {
        return;
    }

    map = L.map(mapEl.value, {
        center: DEFAULT_CENTER,
        zoom: DEFAULT_ZOOM,
        preferCanvas: true,
    });

    const tileUrl = props.tileUrl ?? DEFAULT_TILE;
    const attribution = props.attribution ?? DEFAULT_ATTRIBUTION;

    L.tileLayer(tileUrl, { attribution, maxZoom: 19 }).addTo(map);

    clusterGroup = L.markerClusterGroup({ chunkedLoading: true });
    map.addLayer(clusterGroup);

    map.on('moveend', onViewportChange);
    map.on('zoomend', onViewportChange);

    // Initial load: use global fetch so we fit to whatever the default filters are
    fetchAndFitFilters();
});

onBeforeUnmount(() => {
    if (viewportDebounce !== null) {
        clearTimeout(viewportDebounce);
    }

    if (suppressTimer !== null) {
        clearTimeout(suppressTimer);
    }

    viewportController?.abort();
    filterController?.abort();

    map?.off('moveend', onViewportChange);
    map?.off('zoomend', onViewportChange);
    map?.remove();
    map = null;
    clusterGroup = null;
});

// When filters change: do a global fetch + fitBounds
watch(
    () => props.filters,
    () => {
        fetchAndFitFilters();
    },
    { deep: true },
);

defineExpose({ markerCount });
</script>

<template>
    <div class="relative w-full">
        <!-- Top loading bar — shown during filter-change fetches -->
        <Transition name="ev-bar">
            <div
                v-if="loadingFilter"
                class="absolute top-0 left-0 z-[600] h-0.5 w-full overflow-hidden rounded-t-2xl"
                aria-hidden="true"
            >
                <div class="ev-progress-bar h-full bg-[#6366f1]" />
            </div>
        </Transition>

        <!-- Viewport loading pill (pan/zoom) -->
        <div
            v-if="loading && !loadingFilter"
            class="pointer-events-none absolute top-3 right-3 z-[500] flex items-center gap-2 rounded-full bg-white/90 px-3 py-1.5 text-xs font-medium text-neutral-600 shadow backdrop-blur-sm dark:bg-[#171717]/90 dark:text-neutral-300"
            aria-live="polite"
        >
            <div
                class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-[#6366f1] border-t-transparent"
            />
            Loading markers…
        </div>

        <!-- Filter loading pill -->
        <div
            v-else-if="loadingFilter"
            class="pointer-events-none absolute top-3 right-3 z-[500] flex items-center gap-2 rounded-full bg-white/90 px-3 py-1.5 text-xs font-medium text-neutral-600 shadow backdrop-blur-sm dark:bg-[#171717]/90 dark:text-neutral-300"
            aria-live="polite"
        >
            <div
                class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-[#6366f1] border-t-transparent"
            />
            Filtering map…
        </div>

        <!-- Marker count -->
        <div
            v-else-if="markerCount > 0"
            class="pointer-events-none absolute top-3 right-3 z-[500] rounded-full bg-white/90 px-3 py-1.5 text-xs font-medium text-neutral-600 shadow backdrop-blur-sm dark:bg-[#171717]/90 dark:text-neutral-300"
        >
            {{ markerCount.toLocaleString() }} event{{
                markerCount !== 1 ? 's' : ''
            }}
            in view
        </div>

        <!-- Reset view button -->
        <button
            type="button"
            class="absolute bottom-5 left-1/2 z-[500] flex -translate-x-1/2 items-center gap-1.5 rounded-full border border-[#c7d2fe] bg-white/95 px-4 py-2 text-xs font-semibold text-[#4338ca] shadow backdrop-blur-sm transition-colors hover:bg-[#eef2ff] dark:border-[#3730a3]/50 dark:bg-[#171717]/95 dark:text-[#a5b4fc] dark:hover:bg-[#312e81]/40"
            aria-label="Reset map to default view"
            @click="resetView"
        >
            <svg
                class="h-3.5 w-3.5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                aria-hidden="true"
            >
                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                <path d="M3 3v5h5" />
            </svg>
            Reset view
        </button>

        <!-- Leaflet map container -->
        <div
            ref="mapEl"
            class="w-full rounded-2xl"
            style="height: 70vh; min-height: 400px"
            aria-label="Events map"
        />
    </div>
</template>

<style scoped>
/* Indeterminate progress bar animation */
.ev-progress-bar {
    width: 40%;
    animation: ev-progress 1.4s ease-in-out infinite;
    border-radius: 9999px;
}

@keyframes ev-progress {
    0% {
        transform: translateX(-100%);
        width: 40%;
    }
    50% {
        width: 60%;
    }
    100% {
        transform: translateX(280%);
        width: 40%;
    }
}

.ev-bar-enter-active,
.ev-bar-leave-active {
    transition: opacity 0.2s ease;
}
.ev-bar-enter-from,
.ev-bar-leave-to {
    opacity: 0;
}
</style>
