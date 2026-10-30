<script setup lang="ts">
import type { ChatFilePart } from '@laravel/converse-vue';
import FileChip from '@/components/chat/FileChip.vue';

/**
 * A just-sent file links to an object URL and a stored one to a signed link,
 * so images preview in place and anything else opens in a new tab.
 */
defineProps<{
    files: ChatFilePart[];
}>();
</script>

<template>
    <div
        v-if="files.length > 0"
        class="flex flex-wrap justify-end gap-2 self-end"
    >
        <template
            v-for="(file, index) in files"
            :key="`${file.filename}-${index}`"
        >
            <a
                v-if="file.url && file.mediaType?.startsWith('image/')"
                :href="file.url"
                target="_blank"
                rel="noreferrer"
            >
                <img
                    :src="file.url"
                    :alt="file.filename"
                    class="size-24 rounded-lg border object-cover"
                />
            </a>
            <FileChip v-else :name="file.filename" :href="file.url" />
        </template>
    </div>
</template>
