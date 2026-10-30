<script setup lang="ts">
import { FileIcon, XIcon } from '@lucide/vue';

defineProps<{
    name: string;
    href?: string | null;
    removable?: boolean;
}>();

const emit = defineEmits<{
    remove: [];
}>();
</script>

<template>
    <span
        class="inline-flex h-7 max-w-56 items-center gap-1.5 rounded-md border bg-background px-2 text-xs"
    >
        <FileIcon class="size-3.5 shrink-0 text-muted-foreground" />
        <a
            v-if="href"
            :href="href"
            target="_blank"
            rel="noreferrer"
            class="truncate hover:underline"
        >
            {{ name || 'Attachment' }}
        </a>
        <span v-else class="truncate">{{ name || 'Attachment' }}</span>
        <button
            v-if="removable"
            type="button"
            :aria-label="`Remove ${name}`"
            class="-mr-1 rounded-sm p-0.5 text-muted-foreground hover:text-foreground"
            @click="emit('remove')"
        >
            <XIcon class="size-3" />
        </button>
    </span>
</template>
