<script setup lang="ts">
import {
    CircleAlertIcon,
    CircleCheckIcon,
    LoaderCircleIcon,
} from '@lucide/vue';

defineProps<{
    status?: 'running' | 'error';
}>();
</script>

<template>
    <LoaderCircleIcon v-if="status === 'running'" class="animate-spin" />
    <CircleAlertIcon v-else-if="status === 'error'" />
    <CircleCheckIcon v-else />
</template>
