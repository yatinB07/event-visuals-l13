<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import Collapsible from '@/components/ui/collapsible/Collapsible.vue';
import CollapsibleContent from '@/components/ui/collapsible/CollapsibleContent.vue';
import CollapsibleTrigger from '@/components/ui/collapsible/CollapsibleTrigger.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

interface FaqItem {
    q: string;
    a: string;
}

const faqs: FaqItem[] = [
    {
        q: 'How do I register for an event?',
        a: "Find the event you're interested in by browsing the Events page or using filters. Click on the event card to open its detail panel, then fill in the registration form with your name and email. You'll receive a confirmation once your registration is complete.",
    },
    {
        q: 'Are event listings free to browse?',
        a: 'Absolutely. Browsing and discovering events on Event Visuals is completely free. Individual event ticket prices vary by organiser and are displayed clearly on each event card — no surprises.',
    },
    {
        q: 'What does "Sold Out" mean on an event?',
        a: 'A "Sold Out" badge means the event has reached its maximum registered capacity. You cannot register for a sold-out event, but the listing stays visible so you can stay informed and look out for future editions.',
    },
    {
        q: 'Can I cancel or transfer my registration?',
        a: 'Cancellation and transfer policies are set by individual event organisers. Please contact the event organiser directly using the details provided in your confirmation email, or reach out to us if you need help locating them.',
    },
    {
        q: 'How are events curated?',
        a: 'Our team reviews each event for completeness, accuracy, and quality before it goes live. We verify venue details, check pricing transparency, and ensure the event information meets our content standards. This keeps the listing quality consistently high.',
    },
    {
        q: 'What types of events can I find?',
        a: 'Event Visuals hosts a wide range of events: concerts and music festivals, tech conferences, workshops, art exhibitions, sports events, networking meetups, cultural celebrations, and more. Use the type filter on the Events page to narrow down to your preferred category.',
    },
    {
        q: 'Is my personal data safe?',
        a: 'Yes. We take privacy seriously. Registration data is used only for event-related communications and is never sold to third parties. You can request deletion of your data at any time by contacting us.',
    },
    {
        q: 'How do I list my own event?',
        a: "We're currently onboarding select event organisers. If you'd like to list your event on Event Visuals, get in touch via the Contact page and tell us about your event. Our team will be happy to discuss the options.",
    },
];

const openIndex = ref<number | null>(null);

function toggle(i: number) {
    openIndex.value = openIndex.value === i ? null : i;
}
</script>

<template>
    <PublicLayout>
        <Head title="FAQ — Event Visuals" />

        <!-- ── Hero ── -->
        <section class="bg-white dark:bg-[#0a0a0a]">
            <div
                class="mx-auto max-w-screen-xl px-4 pt-20 pb-12 text-center sm:px-6 sm:pt-28"
            >
                <span
                    class="mb-6 inline-flex items-center gap-2 rounded-full border border-[#c7d2fe] bg-[#eef2ff] px-3.5 py-1 text-xs font-semibold text-[#4338ca] dark:border-[#3730a3]/50 dark:bg-[#312e81]/30 dark:text-[#a5b4fc]"
                >
                    Frequently asked questions
                </span>
                <h1
                    class="text-4xl font-bold tracking-tight text-neutral-900 sm:text-5xl dark:text-white"
                >
                    Got <span class="text-[#6366f1]">questions?</span>
                </h1>
                <p
                    class="mx-auto mt-4 max-w-md text-lg text-neutral-500 dark:text-neutral-400"
                >
                    Everything you need to know about browsing and registering
                    for events on Event Visuals.
                </p>
            </div>
        </section>

        <!-- ── FAQ accordion ── -->
        <section class="mx-auto max-w-2xl px-4 pb-20 sm:px-6">
            <div class="space-y-3">
                <Collapsible
                    v-for="(item, i) in faqs"
                    :key="i"
                    :open="openIndex === i"
                    class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-ev-card transition-shadow hover:shadow-ev-card-hov dark:border-neutral-800 dark:bg-[#171717]"
                    @update:open="toggle(i)"
                >
                    <CollapsibleTrigger
                        class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
                        :aria-expanded="openIndex === i"
                    >
                        <span
                            class="text-sm leading-snug font-medium text-neutral-900 dark:text-white"
                        >
                            {{ item.q }}
                        </span>
                        <span
                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg transition-colors"
                            :class="
                                openIndex === i
                                    ? 'bg-[#6366f1] text-white'
                                    : 'bg-neutral-100 text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400'
                            "
                        >
                            <svg
                                class="h-3.5 w-3.5 transition-transform duration-200"
                                :class="openIndex === i ? 'rotate-180' : ''"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                aria-hidden="true"
                            >
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </span>
                    </CollapsibleTrigger>
                    <CollapsibleContent>
                        <div
                            class="border-t border-neutral-100 px-5 pt-4 pb-5 dark:border-neutral-800"
                        >
                            <p
                                class="text-sm leading-relaxed text-neutral-600 dark:text-neutral-400"
                            >
                                {{ item.a }}
                            </p>
                        </div>
                    </CollapsibleContent>
                </Collapsible>
            </div>

            <!-- Still have questions -->
            <div
                class="mt-12 rounded-2xl border border-neutral-100 bg-white p-8 text-center shadow-ev-card dark:border-neutral-800 dark:bg-[#171717]"
            >
                <h3 class="font-semibold text-neutral-900 dark:text-white">
                    Still have questions?
                </h3>
                <p class="mt-2 text-sm text-neutral-500 dark:text-neutral-400">
                    Can't find the answer you're looking for? Our team is here
                    to help.
                </p>
                <Link
                    href="/contact"
                    class="mt-5 inline-flex items-center gap-2 rounded-full bg-[#6366f1] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#4f46e5]"
                >
                    Contact us
                    <svg
                        width="14"
                        height="14"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <line x1="5" y1="12" x2="19" y2="12" />
                        <polyline points="12 5 19 12 12 19" />
                    </svg>
                </Link>
            </div>
        </section>
    </PublicLayout>
</template>
