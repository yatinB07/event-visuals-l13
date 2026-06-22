<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const { isCurrentUrl } = useCurrentUrl();
const { resolvedAppearance, updateAppearance } = useAppearance();

const mobileOpen = ref(false);

function toggleMobile() {
    mobileOpen.value = !mobileOpen.value;
}

function closeMobile() {
    mobileOpen.value = false;
}

function toggleTheme() {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}

const navLinks = [
    { label: 'Home', href: '/' },
    { label: 'Events', href: '/events' },
    { label: 'About', href: '/about' },
    { label: 'Contact', href: '/contact' },
    { label: 'FAQ', href: '/faq' },
];

// Close mobile menu on route change
watch(
    () => mobileOpen.value,
    (val) => {
        if (val) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    },
);
</script>

<template>
    <div
        class="flex min-h-screen flex-col bg-neutral-50 text-neutral-900 dark:bg-[#0a0a0a] dark:text-neutral-100"
    >
        <!-- Skip link — visually hidden until focused -->
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[1000] focus:rounded-lg focus:bg-[#6366f1] focus:px-4 focus:py-2 focus:text-white"
        >Skip to main content</a>

        <!-- ── Sticky Navbar ── -->
        <header
            class="sticky top-0 z-50 w-full border-b border-neutral-200/60 bg-white/80 backdrop-blur-md dark:border-neutral-800/60 dark:bg-[#111111]/80"
        >
            <div
                class="mx-auto flex h-14 max-w-screen-xl items-center justify-between gap-4 px-4 sm:px-6"
            >
                <!-- Brand wordmark -->
                <Link
                    href="/"
                    class="flex shrink-0 items-center gap-2 select-none"
                    @click="closeMobile"
                >
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#6366f1]"
                    >
                        <svg
                            width="14"
                            height="14"
                            viewBox="0 0 14 14"
                            fill="none"
                            aria-hidden="true"
                        >
                            <rect
                                x="2"
                                y="2"
                                width="7"
                                height="2"
                                rx="1"
                                fill="white"
                            />
                            <rect
                                x="2"
                                y="6"
                                width="6"
                                height="2"
                                rx="1"
                                fill="white"
                            />
                            <rect
                                x="2"
                                y="10"
                                width="7"
                                height="2"
                                rx="1"
                                fill="white"
                            />
                        </svg>
                    </span>
                    <span
                        class="text-sm font-semibold tracking-tight text-neutral-900 dark:text-white"
                        >Event Visuals</span
                    >
                </Link>

                <!-- Desktop nav -->
                <nav
                    class="hidden items-center gap-1 md:flex"
                    aria-label="Main navigation"
                >
                    <Link
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="rounded-lg px-3 py-1.5 text-sm font-medium transition-colors"
                        :class="
                            isCurrentUrl(link.href)
                                ? 'bg-[#eef2ff] text-[#6366f1] dark:bg-[#312e81]/30 dark:text-[#a5b4fc]'
                                : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800 dark:hover:text-white'
                        "
                    >
                        {{ link.label }}
                    </Link>
                </nav>

                <!-- Right controls -->
                <div class="flex items-center gap-2">
                    <!-- Dark/light toggle -->
                    <button
                        type="button"
                        aria-label="Toggle dark mode"
                        class="flex h-9 w-9 items-center justify-center rounded-xl text-neutral-500 transition-colors hover:bg-neutral-100 dark:text-neutral-400 dark:hover:bg-neutral-800"
                        @click="toggleTheme"
                    >
                        <!-- Sun (shown in dark mode) -->
                        <svg
                            v-if="resolvedAppearance === 'dark'"
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <circle cx="12" cy="12" r="5" />
                            <line x1="12" y1="1" x2="12" y2="3" />
                            <line x1="12" y1="21" x2="12" y2="23" />
                            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64" />
                            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78" />
                            <line x1="1" y1="12" x2="3" y2="12" />
                            <line x1="21" y1="12" x2="23" y2="12" />
                            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36" />
                            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22" />
                        </svg>
                        <!-- Moon (shown in light mode) -->
                        <svg
                            v-else
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path
                                d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"
                            />
                        </svg>
                    </button>

                    <!-- Browse events CTA pill (desktop) -->
                    <Link
                        href="/events"
                        class="hidden items-center rounded-full bg-[#6366f1] px-4 py-1.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#4f46e5] sm:inline-flex"
                    >
                        Browse events
                    </Link>

                    <!-- Hamburger (mobile) -->
                    <button
                        type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-xl text-neutral-500 transition-colors hover:bg-neutral-100 md:hidden dark:text-neutral-400 dark:hover:bg-neutral-800"
                        :aria-expanded="mobileOpen"
                        aria-label="Open menu"
                        @click="toggleMobile"
                    >
                        <svg
                            v-if="!mobileOpen"
                            width="20"
                            height="20"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <line x1="3" y1="6" x2="21" y2="6" />
                            <line x1="3" y1="12" x2="21" y2="12" />
                            <line x1="3" y1="18" x2="21" y2="18" />
                        </svg>
                        <svg
                            v-else
                            width="20"
                            height="20"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <line x1="18" y1="6" x2="6" y2="18" />
                            <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile drawer -->
            <Transition
                enter-active-class="transition-all duration-200 ease-out"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition-all duration-150 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <nav
                    v-if="mobileOpen"
                    class="border-t border-neutral-200/60 bg-white/95 px-4 pt-3 pb-4 backdrop-blur-md md:hidden dark:border-neutral-800/60 dark:bg-[#111111]/95"
                    aria-label="Mobile navigation"
                >
                    <div class="flex flex-col gap-1">
                        <Link
                            v-for="link in navLinks"
                            :key="link.href"
                            :href="link.href"
                            class="rounded-xl px-4 py-2.5 text-sm font-medium transition-colors"
                            :class="
                                isCurrentUrl(link.href)
                                    ? 'bg-[#eef2ff] text-[#6366f1] dark:bg-[#312e81]/30 dark:text-[#a5b4fc]'
                                    : 'text-neutral-700 hover:bg-neutral-100 dark:text-neutral-300 dark:hover:bg-neutral-800'
                            "
                            @click="closeMobile"
                        >
                            {{ link.label }}
                        </Link>
                        <div
                            class="mt-2 border-t border-neutral-100 pt-2 dark:border-neutral-800"
                        >
                            <Link
                                href="/events"
                                class="flex w-full items-center justify-center rounded-full bg-[#6366f1] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#4f46e5]"
                                @click="closeMobile"
                            >
                                Browse events
                            </Link>
                        </div>
                    </div>
                </nav>
            </Transition>
        </header>

        <!-- ── Page content ── -->
        <main id="main-content" class="flex-1">
            <slot />
        </main>

        <!-- ── Footer ── -->
        <footer
            class="border-t border-neutral-200/60 bg-white dark:border-neutral-800/60 dark:bg-[#111111]"
        >
            <div class="mx-auto max-w-screen-xl px-4 py-12 sm:px-6">
                <div
                    class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <!-- Brand column -->
                    <div class="lg:col-span-2">
                        <Link
                            href="/"
                            class="mb-4 inline-flex items-center gap-2"
                        >
                            <span
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#6366f1]"
                            >
                                <svg
                                    width="14"
                                    height="14"
                                    viewBox="0 0 14 14"
                                    fill="none"
                                    aria-hidden="true"
                                >
                                    <rect
                                        x="2"
                                        y="2"
                                        width="7"
                                        height="2"
                                        rx="1"
                                        fill="white"
                                    />
                                    <rect
                                        x="2"
                                        y="6"
                                        width="6"
                                        height="2"
                                        rx="1"
                                        fill="white"
                                    />
                                    <rect
                                        x="2"
                                        y="10"
                                        width="7"
                                        height="2"
                                        rx="1"
                                        fill="white"
                                    />
                                </svg>
                            </span>
                            <span
                                class="text-sm font-semibold tracking-tight text-neutral-900 dark:text-white"
                                >Event Visuals</span
                            >
                        </Link>
                        <p
                            class="max-w-xs text-sm leading-relaxed text-neutral-500 dark:text-neutral-400"
                        >
                            Discover, browse, and register for exceptional
                            events around the world. Beautifully curated for
                            every occasion.
                        </p>
                    </div>

                    <!-- Explore column -->
                    <div>
                        <p
                            class="mb-4 text-xs font-semibold tracking-widest text-neutral-400 uppercase"
                        >
                            Explore
                        </p>
                        <ul class="space-y-2.5">
                            <li>
                                <Link
                                    href="/events"
                                    class="text-sm text-neutral-600 transition-colors hover:text-[#6366f1] dark:text-neutral-400 dark:hover:text-[#a5b4fc]"
                                    >Events</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/about"
                                    class="text-sm text-neutral-600 transition-colors hover:text-[#6366f1] dark:text-neutral-400 dark:hover:text-[#a5b4fc]"
                                    >About</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/faq"
                                    class="text-sm text-neutral-600 transition-colors hover:text-[#6366f1] dark:text-neutral-400 dark:hover:text-[#a5b4fc]"
                                    >FAQ</Link
                                >
                            </li>
                        </ul>
                    </div>

                    <!-- Company column -->
                    <div>
                        <p
                            class="mb-4 text-xs font-semibold tracking-widest text-neutral-400 uppercase"
                        >
                            Company
                        </p>
                        <ul class="space-y-2.5">
                            <li>
                                <Link
                                    href="/about"
                                    class="text-sm text-neutral-600 transition-colors hover:text-[#6366f1] dark:text-neutral-400 dark:hover:text-[#a5b4fc]"
                                    >Our Story</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/contact"
                                    class="text-sm text-neutral-600 transition-colors hover:text-[#6366f1] dark:text-neutral-400 dark:hover:text-[#a5b4fc]"
                                    >Contact</Link
                                >
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Bottom bar -->
                <div
                    class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-neutral-100 pt-8 sm:flex-row dark:border-neutral-800"
                >
                    <p class="text-xs text-neutral-400">
                        &copy; {{ new Date().getFullYear() }} Event Visuals. All
                        rights reserved.
                    </p>
                    <p class="text-xs text-neutral-300 dark:text-neutral-600">
                        Built with care for events that matter.
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>
