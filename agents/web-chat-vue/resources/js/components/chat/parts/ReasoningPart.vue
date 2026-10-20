<script setup lang="ts">
import { computed, ref } from 'vue';
import TextPart from '@/components/chat/parts/TextPart.vue';
import StatusIcon from '@/components/chat/StatusIcon.vue';
import {
    TraceCollapsible,
    TraceCollapsibleContent,
    TraceCollapsibleTrigger,
    TraceIcon,
    TraceLine,
    TraceTitle,
} from '@/components/ui/trace';

const props = defineProps<{
    text: string;
    isRunning: boolean;
}>();

const isOpen = ref<boolean>();
const status = computed(() => (props.isRunning ? 'running' : undefined));
</script>

<template>
    <!-- Open while the model thinks, then close, unless the person toggled it. -->
    <TraceCollapsible
        :open="isOpen ?? isRunning"
        @update:open="(open) => (isOpen = open)"
    >
        <TraceCollapsibleTrigger>
            <TraceLine :status="status">
                <TraceIcon>
                    <StatusIcon :status="status" />
                </TraceIcon>
                <TraceTitle>{{
                    isRunning ? 'Thinking' : 'Thought'
                }}</TraceTitle>
            </TraceLine>
        </TraceCollapsibleTrigger>
        <TraceCollapsibleContent class="[&_.typeset]:text-muted-foreground">
            <TextPart :text="text" />
        </TraceCollapsibleContent>
    </TraceCollapsible>
</template>
