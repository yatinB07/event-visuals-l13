<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useAppearance } from '@/composables/useAppearance';
import type { Appearance } from '@/types';

const { appearance, resolvedAppearance, updateAppearance } = useAppearance();

const TriggerIcon = computed(() => {
    if (appearance.value === 'system') {
        return Monitor;
    }

    return resolvedAppearance.value === 'dark' ? Moon : Sun;
});

const options = [
    { value: 'light' as Appearance, label: 'Light', Icon: Sun },
    { value: 'dark' as Appearance, label: 'Dark', Icon: Moon },
    { value: 'system' as Appearance, label: 'System', Icon: Monitor },
];

function onAppearanceChange(
    value: string | number | boolean | bigint | Record<string, unknown> | null,
) {
    if (value === 'light' || value === 'dark' || value === 'system') {
        updateAppearance(value);
    }
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="h-8 w-8"
                aria-label="Toggle theme"
            >
                <component :is="TriggerIcon" class="h-4 w-4" />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-40">
            <DropdownMenuLabel>Theme</DropdownMenuLabel>
            <DropdownMenuRadioGroup
                :model-value="appearance"
                @update:model-value="onAppearanceChange"
            >
                <DropdownMenuRadioItem
                    v-for="{ value, label, Icon } in options"
                    :key="value"
                    :value="value"
                    class="gap-2"
                >
                    <component :is="Icon" class="h-4 w-4" />
                    {{ label }}
                </DropdownMenuRadioItem>
            </DropdownMenuRadioGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
