<script setup lang="ts">
import type { ChatDataPart } from '@laravel/converse-vue';
import { computed } from 'vue';
import StatusIcon from '@/components/chat/StatusIcon.vue';
import { TraceIcon, TraceLine, TraceTitle } from '@/components/ui/trace';

/**
 * A tool the provider runs itself, such as web search.
 */
const props = defineProps<{
    part: ChatDataPart;
    isStreaming: boolean;
}>();

const isDone = computed(
    () => props.part.data.status === 'completed' || !props.isStreaming,
);

const title = computed(() => {
    const type =
        typeof props.part.data.type === 'string'
            ? props.part.data.type
            : 'tool';
    const data = props.part.data.data as
        | { action?: { query?: unknown }; query?: unknown }
        | undefined;
    const query = data?.action?.query ?? data?.query;

    return type.includes('web_search')
        ? `${isDone.value ? 'Searched' : 'Searching'} ${
              typeof query === 'string' ? `the web for “${query}”` : 'the web'
          }`
        : `${isDone.value ? 'Ran' : 'Running'} ${type}`;
});
</script>

<template>
    <TraceLine :status="isDone ? undefined : 'running'">
        <TraceIcon>
            <StatusIcon :status="isDone ? undefined : 'running'" />
        </TraceIcon>
        <TraceTitle>{{ title }}</TraceTitle>
    </TraceLine>
</template>
