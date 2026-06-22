<script setup lang="ts">
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{
    latitude: number;
    longitude: number;
    label?: string;
    tileUrl?: string;
    attribution?: string;
}>();

const el = ref<HTMLElement | null>(null);
let map: L.Map | null = null;

onMounted(() => {
    if (!el.value || !props.latitude || !props.longitude) {
        return;
    }

    // Fix Leaflet's default marker asset paths under the Vite bundler.
    L.Icon.Default.mergeOptions({
        iconRetinaUrl: markerIcon2x,
        iconUrl: markerIcon,
        shadowUrl: markerShadow,
    });

    map = L.map(el.value, {
        scrollWheelZoom: false, // don't hijack page scroll
        zoomControl: true,
    }).setView([props.latitude, props.longitude], 13);

    L.tileLayer(
        props.tileUrl ?? 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution: props.attribution ?? '© OpenStreetMap contributors',
            maxZoom: 19,
        },
    ).addTo(map);

    const marker = L.marker([props.latitude, props.longitude]).addTo(map);

    if (props.label) {
        marker.bindPopup(props.label);
    }
});

onBeforeUnmount(() => {
    map?.remove();
    map = null;
});
</script>

<template>
    <div
        ref="el"
        class="h-56 w-full overflow-hidden rounded-2xl border border-neutral-200 dark:border-neutral-800"
        role="region"
        aria-label="Event location map"
    />
</template>
