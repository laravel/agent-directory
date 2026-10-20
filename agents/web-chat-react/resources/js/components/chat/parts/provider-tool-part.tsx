import type { ChatDataPart } from '@laravel/converse-react';
import { StatusIcon } from '@/components/chat/status-icon';
import { TraceIcon, TraceLine, TraceTitle } from '@/components/ui/trace';

/**
 * A tool the provider runs itself, such as web search.
 */
export function ProviderToolPart({
    part,
    isStreaming,
}: {
    part: ChatDataPart;
    isStreaming: boolean;
}) {
    const type = typeof part.data.type === 'string' ? part.data.type : 'tool';
    const isDone = part.data.status === 'completed' || !isStreaming;
    const data = part.data.data as
        | { action?: { query?: unknown }; query?: unknown }
        | undefined;
    const query = data?.action?.query ?? data?.query;

    const title = type.includes('web_search')
        ? `${isDone ? 'Searched' : 'Searching'} ${
              typeof query === 'string' ? `the web for “${query}”` : 'the web'
          }`
        : `${isDone ? 'Ran' : 'Running'} ${type}`;

    return (
        <TraceLine status={isDone ? undefined : 'running'}>
            <TraceIcon>
                <StatusIcon status={isDone ? undefined : 'running'} />
            </TraceIcon>
            <TraceTitle>{title}</TraceTitle>
        </TraceLine>
    );
}
