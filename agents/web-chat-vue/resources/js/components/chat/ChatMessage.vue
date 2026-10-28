<script setup lang="ts">
import { promptAttribute } from '@laravel/converse-vue';
import type {
    ChatDataPart,
    ChatFilePart,
    ChatMessage as ChatMessageData,
    ChatMessagePart,
    ChatReasoningPart,
    ChatToolPart,
} from '@laravel/converse-vue';
import { computed } from 'vue';
import MessageActions from '@/components/chat/MessageActions.vue';
import FilesPart from '@/components/chat/parts/FilesPart.vue';
import ProviderToolPart from '@/components/chat/parts/ProviderToolPart.vue';
import ReasoningPart from '@/components/chat/parts/ReasoningPart.vue';
import SourcesPart from '@/components/chat/parts/SourcesPart.vue';
import TextPart from '@/components/chat/parts/TextPart.vue';
import ToolPart from '@/components/chat/parts/ToolPart.vue';
import StatusIcon from '@/components/chat/StatusIcon.vue';
import { Bubble, BubbleContent } from '@/components/ui/bubble';
import { Message, MessageContent } from '@/components/ui/message';
import { Trace, TraceIcon, TraceLine, TraceTitle } from '@/components/ui/trace';

type StepPart = ChatReasoningPart | ChatToolPart | ChatDataPart;

type Block =
    | { type: 'text'; key: string; text: string }
    | { type: 'steps'; key: string; steps: { key: string; part: StepPart }[] };

const props = defineProps<{
    message: ChatMessageData;
    isAwaitingContent: boolean;
    onRetry?: () => void;
}>();

const isStreaming = computed(() => props.message.status === 'streaming');
const blocks = computed(() => groupParts(props.message.parts));
const lastPart = computed(() => props.message.parts.at(-1));
const files = computed(() =>
    props.message.parts.filter(
        (part): part is ChatFilePart => part.type === 'file',
    ),
);

/**
 * Text splits the steps into runs, and each run of steps gets its own Trace.
 */
function groupParts(parts: ChatMessagePart[]): Block[] {
    return parts.reduce<Block[]>((blocks, part, index) => {
        const last = blocks.at(-1);

        if (part.type === 'text') {
            if (last?.type === 'text') {
                last.text += part.text;
            } else if (part.text.trim()) {
                blocks.push({
                    type: 'text',
                    key: `text-${index}`,
                    text: part.text,
                });
            }

            return blocks;
        }

        if (!isStepPart(parts, part, index)) {
            return blocks;
        }

        const step = { key: stepKey(part, index), part };

        if (last?.type === 'steps') {
            last.steps.push(step);
        } else {
            blocks.push({
                type: 'steps',
                key: `steps-${index}`,
                steps: [step],
            });
        }

        return blocks;
    }, []);
}

/**
 * Tool calls keep their own IDs, so a step stays the same component as it
 * moves from running to done.
 */
function stepKey(part: StepPart, index: number): string {
    switch (part.type) {
        case 'dynamic-tool':
            return part.toolCallId;
        case 'reasoning':
            return `reasoning-${index}`;
        default:
            return typeof part.data.itemId === 'string'
                ? part.data.itemId
                : `provider-tool-${index}`;
    }
}

/**
 * Laravel AI streams each stage of a provider tool call as its own part, so
 * only the newest stage of each call is a step.
 */
function isStepPart(
    parts: ChatMessagePart[],
    part: ChatMessagePart,
    index: number,
): part is StepPart {
    if (part.type === 'reasoning') {
        return part.text.trim() !== '';
    }

    if (part.type === 'dynamic-tool') {
        return true;
    }

    if (part.type !== 'data-provider-tool') {
        return false;
    }

    const itemId = (part as ChatDataPart).data.itemId;

    return !parts
        .slice(index + 1)
        .some(
            (later) =>
                later.type === 'data-provider-tool' &&
                (later as ChatDataPart).data.itemId === itemId,
        );
}

/**
 * Whether the newest step already shows a spinner of its own, so the message
 * needs no separate running indicator.
 */
function isShowingProgress(part?: ChatMessagePart): boolean {
    switch (part?.type) {
        case 'reasoning':
            return part.text.trim() !== '';
        case 'dynamic-tool':
            return !['complete', 'error', 'denied'].includes(part.state);
        case 'data-provider-tool':
            return (part as ChatDataPart).data.status !== 'completed';
        default:
            return false;
    }
}
</script>

<template>
    <Message v-if="message.role === 'user'" align="end">
        <MessageContent v-bind="{ [promptAttribute]: '' }">
            <FilesPart :files="files" />
            <Bubble v-if="message.content" align="end" variant="muted">
                <BubbleContent class="whitespace-pre-wrap">
                    {{ message.content }}
                </BubbleContent>
            </Bubble>
        </MessageContent>
    </Message>

    <Message v-else align="start">
        <MessageContent>
            <template v-for="block in blocks" :key="block.key">
                <TextPart v-if="block.type === 'text'" :text="block.text" />
                <Trace v-else>
                    <template v-for="{ key, part } in block.steps" :key="key">
                        <ReasoningPart
                            v-if="part.type === 'reasoning'"
                            :text="part.text"
                            :is-running="isStreaming && part === lastPart"
                        />
                        <ToolPart
                            v-else-if="part.type === 'dynamic-tool'"
                            :part="part"
                        />
                        <ProviderToolPart
                            v-else
                            :part="part"
                            :is-streaming="isStreaming"
                        />
                    </template>
                </Trace>
            </template>

            <Trace
                v-if="
                    isAwaitingContent ||
                    (isStreaming && !isShowingProgress(lastPart))
                "
            >
                <TraceLine status="running">
                    <TraceIcon>
                        <StatusIcon status="running" />
                    </TraceIcon>
                    <TraceTitle>Thinking</TraceTitle>
                </TraceLine>
            </Trace>

            <Trace v-if="message.error">
                <TraceLine status="error">
                    <TraceIcon>
                        <StatusIcon status="error" />
                    </TraceIcon>
                    <TraceTitle>{{ message.error }}</TraceTitle>
                </TraceLine>
            </Trace>

            <Trace v-if="message.status === 'cancelled'">
                <TraceLine>
                    <TraceIcon>
                        <StatusIcon status="error" />
                    </TraceIcon>
                    <TraceTitle>Stopped</TraceTitle>
                </TraceLine>
            </Trace>

            <SourcesPart v-if="!isStreaming" :citations="message.citations" />
            <MessageActions
                v-if="!isStreaming && message.content"
                :text="message.content"
                :on-retry="onRetry"
            />
        </MessageContent>
    </Message>
</template>
