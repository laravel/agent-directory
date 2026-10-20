<script setup lang="ts">
import { renderStreamingMarkdown } from '@laravel/converse-vue';

/**
 * Converse escapes the text before rendering it, and closes any markdown a
 * stream leaves open, so the HTML is safe to set while it streams.
 */
defineProps<{
    text: string;
}>();
</script>

<template>
    <div class="typeset typeset-docs" v-html="renderStreamingMarkdown(text)" />
</template>
