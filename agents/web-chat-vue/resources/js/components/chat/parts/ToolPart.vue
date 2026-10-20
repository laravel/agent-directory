<script setup lang="ts">
import { BanIcon, ShieldAlertIcon } from '@lucide/vue';
import type { ChatToolPart } from '@laravel/converse-vue';
import { computed } from 'vue';
import StatusIcon from '@/components/chat/StatusIcon.vue';
import { CodeBlock, CodeBlockContent } from '@/components/ui/code-block';
import {
    TraceCollapsible,
    TraceCollapsibleContent,
    TraceCollapsibleTrigger,
    TraceIcon,
    TraceLine,
    TraceTitle,
} from '@/components/ui/trace';

type ToolLabels = { running: string; done: string; failed: string };

const props = defineProps<{
    part: ChatToolPart;
}>();

const labels = computed(() => toolLabels(props.part));
const isFailed = computed(() => props.part.state === 'error');

function toolLabels({ toolName, input }: ChatToolPart): ToolLabels {
    const name = typeof input.name === 'string' ? `“${input.name}”` : '';

    switch (toolName) {
        case 'get_weather': {
            const city = typeof input.city === 'string' ? input.city : '';

            return {
                running: `check the weather${city && ` in ${city}`}`,
                done: `Checked the weather${city && ` in ${city}`}`,
                failed: `Failed to check the weather${city && ` in ${city}`}`,
            };
        }
        case 'save_memory':
            return {
                running: `save memory ${name}`.trim(),
                done: `Saved memory ${name}`.trim(),
                failed: `Failed to save memory ${name}`.trim(),
            };
        case 'delete_memory':
            return {
                running: `forget ${name || 'a memory'}`,
                done: `Forgot ${name || 'a memory'}`,
                failed: `Failed to forget ${name || 'a memory'}`,
            };
        case 'LoadSkill':
            return {
                running: `load the ${name || 'skill'} skill`,
                done: `Loaded the ${name || 'skill'} skill`,
                failed: `Failed to load the ${name || 'skill'} skill`,
            };
        case 'list_memories':
            return {
                running: 'check memory',
                done: 'Checked memory',
                failed: 'Failed to check memory',
            };
        default:
            return {
                running: `run ${toolName}`,
                done: `Ran ${toolName}`,
                failed: `Failed to run ${toolName}`,
            };
    }
}

function capitalize(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}

function formatOutput(output: string | null): string {
    if (output === null) {
        return 'No result.';
    }

    try {
        return JSON.stringify(JSON.parse(output), null, 2);
    } catch {
        return output;
    }
}
</script>

<template>
    <TraceLine v-if="part.state === 'awaiting_approval'" status="running">
        <TraceIcon>
            <ShieldAlertIcon />
        </TraceIcon>
        <TraceTitle>Waiting for approval to {{ labels.running }}</TraceTitle>
    </TraceLine>

    <TraceLine
        v-else-if="
            part.state === 'running' || part.state === 'approval_responded'
        "
        status="running"
    >
        <TraceIcon>
            <StatusIcon status="running" />
        </TraceIcon>
        <TraceTitle>{{ capitalize(labels.running) }}</TraceTitle>
    </TraceLine>

    <TraceLine v-else-if="part.state === 'denied'">
        <TraceIcon>
            <BanIcon />
        </TraceIcon>
        <TraceTitle>Not allowed to {{ labels.running }}</TraceTitle>
    </TraceLine>

    <TraceCollapsible v-else>
        <TraceCollapsibleTrigger>
            <TraceLine :status="isFailed ? 'error' : undefined">
                <TraceIcon>
                    <StatusIcon :status="isFailed ? 'error' : undefined" />
                </TraceIcon>
                <TraceTitle>
                    {{ isFailed ? labels.failed : labels.done }}
                </TraceTitle>
            </TraceLine>
        </TraceCollapsibleTrigger>
        <TraceCollapsibleContent class="flex flex-col gap-2">
            <CodeBlock size="sm">
                <CodeBlockContent wrap class="max-h-40">{{
                    JSON.stringify(part.input, null, 2)
                }}</CodeBlockContent>
            </CodeBlock>
            <CodeBlock
                size="sm"
                :variant="isFailed ? 'destructive' : 'default'"
            >
                <CodeBlockContent wrap class="max-h-64">{{
                    isFailed
                        ? (part.errorText ?? 'The tool failed.')
                        : formatOutput(part.output)
                }}</CodeBlockContent>
            </CodeBlock>
        </TraceCollapsibleContent>
    </TraceCollapsible>
</template>
