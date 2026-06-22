<script setup lang="ts">
/* eslint-disable vue/no-mutating-props */
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import admin from '@/routes/admin';

export interface EventFormData {
    title: string;
    description: string;
    venue_name: string;
    type: string;
    status: string;
    starts_at: string;
    ends_at: string;
    capacity: string;
    min_price: string;
    currency: string;
    latitude: string;
    longitude: string;
    tags: string[];
}

export interface EventImage {
    id: number;
    url: string;
    sort_order: number;
}

const props = defineProps<{
    form: EventFormData & {
        errors: Record<string, string>;
        processing: boolean;
    };
    statuses: string[];
    types: string[];
    mode: 'create' | 'edit';
    eventId?: string;
    images?: EventImage[];
}>();

const emit = defineEmits<{
    (e: 'submit'): void;
}>();

// ── Tag chip input ─────────────────────────────────────────────────────────
const tagInput = ref('');

function addTag(): void {
    const raw = tagInput.value.trim();

    if (!raw) {
        return;
    }

    const newTags = raw
        .split(',')
        .map((t) => t.trim())
        .filter((t) => t.length > 0 && !props.form.tags.includes(t));

    props.form.tags.push(...newTags);
    tagInput.value = '';
}

function removeTag(index: number): void {
    props.form.tags.splice(index, 1);
}

function handleTagKeydown(e: KeyboardEvent): void {
    if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        addTag();
    }
}

// ── Image manager ──────────────────────────────────────────────────────────
const imageFile = ref<File | null>(null);
const imageInput = ref<HTMLInputElement | null>(null);
const imageError = ref('');
const imageUploading = ref(false);
const imageProgress = ref(0);

const localImages = ref<EventImage[]>(props.images ? [...props.images] : []);

// Keep localImages in sync when parent reloads the images prop
watch(
    () => props.images,
    (imgs) => {
        if (imgs) {
            localImages.value = [...imgs];
        }
    },
);

function onFileChange(e: Event): void {
    const target = e.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;

    imageError.value = '';
    imageFile.value = file;

    if (file) {
        uploadImage(file);
    }
}

function uploadImage(file: File): void {
    if (!props.eventId) {
        return;
    }

    imageUploading.value = true;
    imageProgress.value = 0;
    imageError.value = '';

    router.post(
        admin.events.images.store.url(props.eventId),
        { image: file },
        {
            forceFormData: true,
            onProgress(progress) {
                imageProgress.value = progress?.percentage ?? 0;
            },
            onSuccess() {
                imageUploading.value = false;
                imageProgress.value = 0;
                imageFile.value = null;

                if (imageInput.value) {
                    imageInput.value.value = '';
                }

                router.reload({ only: ['event'] });
            },
            onError(errors) {
                imageUploading.value = false;
                imageProgress.value = 0;
                imageError.value =
                    (errors as Record<string, string>)['image'] ??
                    'Upload failed. Please try again.';

                if (imageInput.value) {
                    imageInput.value.value = '';
                }
            },
        },
    );
}

function deleteImage(imageId: number): void {
    if (!props.eventId) {
        return;
    }

    if (!confirm('Delete this image?')) {
        return;
    }

    router.delete(
        admin.events.images.destroy.url({
            event: props.eventId,
            image: imageId,
        }),
        {
            onSuccess() {
                router.reload({ only: ['event'] });
            },
        },
    );
}

// ── Reorder (up/down buttons) ──────────────────────────────────────────────
function moveImage(index: number, direction: -1 | 1): void {
    if (!props.eventId) {
        return;
    }

    const imgs = [...localImages.value];
    const target = index + direction;

    if (target < 0 || target >= imgs.length) {
        return;
    }

    // Snapshot the pre-reorder state so we can roll back on error.
    const previousImages = [...localImages.value];

    [imgs[index], imgs[target]] = [imgs[target], imgs[index]];
    localImages.value = imgs;

    router.put(
        admin.events.images.reorder.url(props.eventId),
        { ids: imgs.map((i) => i.id) },
        {
            onSuccess() {
                router.reload({ only: ['event'] });
            },
            onError() {
                // Roll back the optimistic reorder so the UI stays consistent.
                localImages.value = previousImages;
            },
        },
    );
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="emit('submit')">
        <!-- Basic Info -->
        <div
            class="rounded-2xl border border-neutral-200/70 bg-white p-6 dark:border-neutral-800/60 dark:bg-neutral-900"
            style="box-shadow: var(--shadow-ev-card)"
        >
            <h2
                class="mb-5 text-sm font-semibold text-neutral-900 dark:text-white"
            >
                Basic Information
            </h2>
            <div class="space-y-4">
                <!-- Title -->
                <div>
                    <label
                        for="title"
                        class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                    >
                        Title <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                        :class="{ 'border-rose-500': form.errors.title }"
                        placeholder="Event title"
                    />
                    <p
                        v-if="form.errors.title"
                        class="mt-1 text-xs text-rose-500"
                    >
                        {{ form.errors.title }}
                    </p>
                </div>

                <!-- Description -->
                <div>
                    <label
                        for="description"
                        class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                    >
                        Description <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="4"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                        :class="{ 'border-rose-500': form.errors.description }"
                        placeholder="Describe the event"
                    />
                    <p
                        v-if="form.errors.description"
                        class="mt-1 text-xs text-rose-500"
                    >
                        {{ form.errors.description }}
                    </p>
                </div>

                <!-- Type + Status row -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="type"
                            class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                        >
                            Type <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="type"
                            v-model="form.type"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                            :class="{ 'border-rose-500': form.errors.type }"
                        >
                            <option value="">Select type…</option>
                            <option v-for="t in types" :key="t" :value="t">
                                {{ t.charAt(0).toUpperCase() + t.slice(1) }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.type"
                            class="mt-1 text-xs text-rose-500"
                        >
                            {{ form.errors.type }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="status"
                            class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                        >
                            Status <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="status"
                            v-model="form.status"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                            :class="{ 'border-rose-500': form.errors.status }"
                        >
                            <option value="">Select status…</option>
                            <option v-for="s in statuses" :key="s" :value="s">
                                {{
                                    s
                                        .replace('_', ' ')
                                        .replace(/\b\w/g, (c) =>
                                            c.toUpperCase(),
                                        )
                                }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.status"
                            class="mt-1 text-xs text-rose-500"
                        >
                            {{ form.errors.status }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Schedule -->
        <div
            class="rounded-2xl border border-neutral-200/70 bg-white p-6 dark:border-neutral-800/60 dark:bg-neutral-900"
            style="box-shadow: var(--shadow-ev-card)"
        >
            <h2
                class="mb-5 text-sm font-semibold text-neutral-900 dark:text-white"
            >
                Schedule
            </h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label
                        for="starts_at"
                        class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                    >
                        Starts At <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="starts_at"
                        v-model="form.starts_at"
                        type="datetime-local"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                        :class="{ 'border-rose-500': form.errors.starts_at }"
                    />
                    <p
                        v-if="form.errors.starts_at"
                        class="mt-1 text-xs text-rose-500"
                    >
                        {{ form.errors.starts_at }}
                    </p>
                </div>
                <div>
                    <label
                        for="ends_at"
                        class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                    >
                        Ends At
                    </label>
                    <input
                        id="ends_at"
                        v-model="form.ends_at"
                        type="datetime-local"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                        :class="{ 'border-rose-500': form.errors.ends_at }"
                    />
                    <p
                        v-if="form.errors.ends_at"
                        class="mt-1 text-xs text-rose-500"
                    >
                        {{ form.errors.ends_at }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Venue & Pricing -->
        <div
            class="rounded-2xl border border-neutral-200/70 bg-white p-6 dark:border-neutral-800/60 dark:bg-neutral-900"
            style="box-shadow: var(--shadow-ev-card)"
        >
            <h2
                class="mb-5 text-sm font-semibold text-neutral-900 dark:text-white"
            >
                Venue &amp; Pricing
            </h2>
            <div class="space-y-4">
                <div>
                    <label
                        for="venue_name"
                        class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                    >
                        Venue Name <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="venue_name"
                        v-model="form.venue_name"
                        type="text"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                        :class="{ 'border-rose-500': form.errors.venue_name }"
                        placeholder="e.g. Madison Square Garden"
                    />
                    <p
                        v-if="form.errors.venue_name"
                        class="mt-1 text-xs text-rose-500"
                    >
                        {{ form.errors.venue_name }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label
                            for="capacity"
                            class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                        >
                            Capacity
                        </label>
                        <input
                            id="capacity"
                            v-model="form.capacity"
                            type="number"
                            min="0"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                            :class="{ 'border-rose-500': form.errors.capacity }"
                            placeholder="0"
                        />
                        <p
                            v-if="form.errors.capacity"
                            class="mt-1 text-xs text-rose-500"
                        >
                            {{ form.errors.capacity }}
                        </p>
                    </div>
                    <div>
                        <label
                            for="min_price"
                            class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                        >
                            Min Price
                        </label>
                        <input
                            id="min_price"
                            v-model="form.min_price"
                            type="number"
                            min="0"
                            step="0.01"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                            :class="{
                                'border-rose-500': form.errors.min_price,
                            }"
                            placeholder="0.00"
                        />
                        <p
                            v-if="form.errors.min_price"
                            class="mt-1 text-xs text-rose-500"
                        >
                            {{ form.errors.min_price }}
                        </p>
                    </div>
                    <div>
                        <label
                            for="currency"
                            class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                        >
                            Currency <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="currency"
                            v-model="form.currency"
                            type="text"
                            maxlength="3"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 uppercase transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                            :class="{ 'border-rose-500': form.errors.currency }"
                            placeholder="USD"
                        />
                        <p
                            v-if="form.errors.currency"
                            class="mt-1 text-xs text-rose-500"
                        >
                            {{ form.errors.currency }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Location -->
        <div
            class="rounded-2xl border border-neutral-200/70 bg-white p-6 dark:border-neutral-800/60 dark:bg-neutral-900"
            style="box-shadow: var(--shadow-ev-card)"
        >
            <h2
                class="mb-5 text-sm font-semibold text-neutral-900 dark:text-white"
            >
                Location
            </h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label
                        for="latitude"
                        class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                    >
                        Latitude <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="latitude"
                        v-model="form.latitude"
                        type="number"
                        step="any"
                        min="-90"
                        max="90"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                        :class="{ 'border-rose-500': form.errors.latitude }"
                        placeholder="e.g. 51.5074"
                    />
                    <p
                        v-if="form.errors.latitude"
                        class="mt-1 text-xs text-rose-500"
                    >
                        {{ form.errors.latitude }}
                    </p>
                </div>
                <div>
                    <label
                        for="longitude"
                        class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                    >
                        Longitude <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="longitude"
                        v-model="form.longitude"
                        type="number"
                        step="any"
                        min="-180"
                        max="180"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                        :class="{ 'border-rose-500': form.errors.longitude }"
                        placeholder="e.g. -0.1278"
                    />
                    <p
                        v-if="form.errors.longitude"
                        class="mt-1 text-xs text-rose-500"
                    >
                        {{ form.errors.longitude }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Tags -->
        <div
            class="rounded-2xl border border-neutral-200/70 bg-white p-6 dark:border-neutral-800/60 dark:bg-neutral-900"
            style="box-shadow: var(--shadow-ev-card)"
        >
            <h2
                class="mb-5 text-sm font-semibold text-neutral-900 dark:text-white"
            >
                Tags
            </h2>
            <div class="flex flex-wrap gap-2">
                <span
                    v-for="(tag, idx) in form.tags"
                    :key="idx"
                    class="inline-flex items-center gap-1 rounded-full bg-[#eef2ff] px-2.5 py-1 text-xs font-medium text-[#4338ca] dark:bg-[#312e81]/40 dark:text-[#a5b4fc]"
                >
                    {{ tag }}
                    <button
                        type="button"
                        class="ml-0.5 rounded-full hover:text-rose-500"
                        :aria-label="`Remove tag ${tag}`"
                        @click="removeTag(idx)"
                    >
                        <svg
                            class="h-3 w-3"
                            viewBox="0 0 12 12"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <line x1="1" y1="1" x2="11" y2="11" />
                            <line x1="11" y1="1" x2="1" y2="11" />
                        </svg>
                    </button>
                </span>
            </div>
            <div class="mt-3 flex gap-2">
                <input
                    v-model="tagInput"
                    type="text"
                    class="flex-1 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 transition outline-none focus:border-[#6366f1] focus:ring-2 focus:ring-[#6366f1]/20 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:focus:border-[#818cf8]"
                    placeholder="Add tags (comma-separated or Enter)"
                    @keydown="handleTagKeydown"
                    @blur="addTag"
                />
                <button
                    type="button"
                    class="rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-600 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800"
                    @click="addTag"
                >
                    Add
                </button>
            </div>
        </div>

        <!-- Image Manager (edit mode only) -->
        <div
            v-if="mode === 'edit' && eventId"
            class="rounded-2xl border border-neutral-200/70 bg-white p-6 dark:border-neutral-800/60 dark:bg-neutral-900"
            style="box-shadow: var(--shadow-ev-card)"
        >
            <h2
                class="mb-5 text-sm font-semibold text-neutral-900 dark:text-white"
            >
                Images
            </h2>

            <!-- Existing images -->
            <div
                v-if="localImages.length > 0"
                class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
            >
                <div
                    v-for="(img, idx) in localImages"
                    :key="img.id"
                    class="group relative overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700"
                >
                    <img
                        :src="img.url"
                        alt="Event image"
                        class="h-28 w-full object-cover"
                        loading="lazy"
                    />
                    <div
                        class="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-black/50 opacity-0 transition-opacity group-hover:opacity-100"
                    >
                        <!-- Reorder up/down -->
                        <div class="flex gap-1">
                            <button
                                type="button"
                                class="rounded-md bg-white/20 px-2 py-1 text-xs text-white backdrop-blur-sm transition hover:bg-white/40 disabled:opacity-40"
                                :disabled="idx === 0"
                                aria-label="Move image up"
                                @click="moveImage(idx, -1)"
                            >
                                ↑
                            </button>
                            <button
                                type="button"
                                class="rounded-md bg-white/20 px-2 py-1 text-xs text-white backdrop-blur-sm transition hover:bg-white/40 disabled:opacity-40"
                                :disabled="idx === localImages.length - 1"
                                aria-label="Move image down"
                                @click="moveImage(idx, 1)"
                            >
                                ↓
                            </button>
                        </div>
                        <!-- Delete -->
                        <button
                            type="button"
                            class="rounded-md bg-rose-500/80 px-2 py-1 text-xs text-white backdrop-blur-sm transition hover:bg-rose-600"
                            aria-label="Delete image"
                            @click="deleteImage(img.id)"
                        >
                            Delete
                        </button>
                    </div>
                    <span
                        class="absolute top-1.5 left-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-black/50 text-xs font-bold text-white"
                    >
                        {{ idx + 1 }}
                    </span>
                </div>
            </div>

            <p
                v-else
                class="mb-4 text-sm text-neutral-400 dark:text-neutral-500"
            >
                No images uploaded yet.
            </p>

            <!-- Upload -->
            <div>
                <label
                    class="mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300"
                >
                    Upload Image
                </label>
                <input
                    ref="imageInput"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="block w-full text-sm text-neutral-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#eef2ff] file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-[#4338ca] hover:file:bg-[#e0e7ff] dark:text-neutral-400 dark:file:bg-[#312e81]/40 dark:file:text-[#a5b4fc]"
                    :disabled="imageUploading"
                    @change="onFileChange"
                />

                <!-- Progress -->
                <div v-if="imageUploading" class="mt-2">
                    <div
                        class="h-1.5 w-full overflow-hidden rounded-full bg-neutral-200 dark:bg-neutral-700"
                    >
                        <div
                            class="h-full rounded-full bg-[#6366f1] transition-all"
                            :style="{ width: `${imageProgress}%` }"
                        />
                    </div>
                    <p class="mt-1 text-xs text-neutral-500">
                        Uploading... {{ imageProgress }}%
                    </p>
                </div>

                <!-- Upload error -->
                <p v-if="imageError" class="mt-1 text-xs text-rose-500">
                    {{ imageError }}
                </p>
            </div>
        </div>
    </form>
</template>
