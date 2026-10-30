import { promptAttribute } from '@laravel/converse-react';
import type {
    ChatDataPart,
    ChatFilePart,
    ChatMessage as ChatMessageData,
    ChatMessagePart,
    ChatReasoningPart,
    ChatToolPart,
} from '@laravel/converse-react';
import { MessageActions } from '@/components/chat/message-actions';
import { FilesPart } from '@/components/chat/parts/files-part';
import { ProviderToolPart } from '@/components/chat/parts/provider-tool-part';
import { ReasoningPart } from '@/components/chat/parts/reasoning-part';
import { SourcesPart } from '@/components/chat/parts/sources-part';
import { TextPart } from '@/components/chat/parts/text-part';
import { ToolPart } from '@/components/chat/parts/tool-part';
import { StatusIcon } from '@/components/chat/status-icon';
import { Bubble, BubbleContent } from '@/components/ui/bubble';
import { Message, MessageContent } from '@/components/ui/message';
import { Trace, TraceIcon, TraceLine, TraceTitle } from '@/components/ui/trace';

type StepPart = ChatReasoningPart | ChatToolPart | ChatDataPart;

type Block =
    | { type: 'text'; key: string; text: string }
    | { type: 'steps'; key: string; steps: { key: string; part: StepPart }[] };

export function ChatMessage({
    message,
    isAwaitingContent,
    onRetry,
}: {
    message: ChatMessageData;
    isAwaitingContent: boolean;
    onRetry?: () => void;
}) {
    if (message.role === 'user') {
        return (
            <Message align="end">
                <MessageContent {...{ [promptAttribute]: '' }}>
                    <FilesPart
                        files={message.parts.filter(
                            (part): part is ChatFilePart =>
                                part.type === 'file',
                        )}
                    />
                    {message.content && (
                        <Bubble align="end" variant="muted">
                            <BubbleContent className="whitespace-pre-wrap">
                                {message.content}
                            </BubbleContent>
                        </Bubble>
                    )}
                </MessageContent>
            </Message>
        );
    }

    const isStreaming = message.status === 'streaming';
    const blocks = groupParts(message.parts);
    const lastPart = message.parts.at(-1);

    return (
        <Message align="start">
            <MessageContent>
                {blocks.map((block) =>
                    block.type === 'text' ? (
                        <TextPart key={block.key} text={block.text} />
                    ) : (
                        <Trace key={block.key}>
                            {block.steps.map(({ key, part }) => {
                                switch (part.type) {
                                    case 'reasoning':
                                        return (
                                            <ReasoningPart
                                                key={key}
                                                text={part.text}
                                                isRunning={
                                                    isStreaming &&
                                                    part === lastPart
                                                }
                                            />
                                        );
                                    case 'dynamic-tool':
                                        return (
                                            <ToolPart key={key} part={part} />
                                        );
                                    default:
                                        return (
                                            <ProviderToolPart
                                                key={key}
                                                part={part}
                                                isStreaming={isStreaming}
                                            />
                                        );
                                }
                            })}
                        </Trace>
                    ),
                )}

                {(isAwaitingContent ||
                    (isStreaming && !isShowingProgress(lastPart))) && (
                    <Trace>
                        <TraceLine status="running">
                            <TraceIcon>
                                <StatusIcon status="running" />
                            </TraceIcon>
                            <TraceTitle>Thinking</TraceTitle>
                        </TraceLine>
                    </Trace>
                )}

                {message.error && (
                    <Trace>
                        <TraceLine status="error">
                            <TraceIcon>
                                <StatusIcon status="error" />
                            </TraceIcon>
                            <TraceTitle>{message.error}</TraceTitle>
                        </TraceLine>
                    </Trace>
                )}

                {message.status === 'cancelled' && (
                    <Trace>
                        <TraceLine>
                            <TraceIcon>
                                <StatusIcon status="error" />
                            </TraceIcon>
                            <TraceTitle>Stopped</TraceTitle>
                        </TraceLine>
                    </Trace>
                )}

                {!isStreaming && <SourcesPart citations={message.citations} />}
                {!isStreaming && message.content && (
                    <MessageActions text={message.content} onRetry={onRetry} />
                )}
            </MessageContent>
        </Message>
    );
}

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
