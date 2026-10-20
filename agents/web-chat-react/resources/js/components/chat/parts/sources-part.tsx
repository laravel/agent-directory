import type { ChatMessage } from '@laravel/converse-react';
import { ArrowUpRightIcon, GlobeIcon } from 'lucide-react';
import {
    Trace,
    TraceCollapsible,
    TraceCollapsibleContent,
    TraceCollapsibleTrigger,
    TraceIcon,
    TraceLine,
    TraceTitle,
} from '@/components/ui/trace';

export function SourcesPart({
    citations,
}: {
    citations: ChatMessage['citations'];
}) {
    const sources = citations.filter(
        (source, index, all) =>
            /^https?:\/\//.test(source.url) &&
            all.findIndex((other) => other.url === source.url) === index,
    );

    if (sources.length === 0) {
        return null;
    }

    return (
        <Trace>
            <TraceCollapsible>
                <TraceCollapsibleTrigger>
                    <TraceLine>
                        <TraceIcon>
                            <GlobeIcon />
                        </TraceIcon>
                        <TraceTitle>
                            Used {sources.length}{' '}
                            {sources.length === 1 ? 'source' : 'sources'}
                        </TraceTitle>
                    </TraceLine>
                </TraceCollapsibleTrigger>
                <TraceCollapsibleContent>
                    <Trace>
                        {sources.map((source) => (
                            <a
                                key={source.url}
                                href={source.url}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <TraceLine>
                                    <TraceIcon>
                                        <GlobeIcon />
                                    </TraceIcon>
                                    <TraceTitle>
                                        {source.title || hostname(source.url)}
                                        <span className="sr-only">
                                            {' '}
                                            (opens in a new tab)
                                        </span>
                                    </TraceTitle>
                                    <TraceIcon>
                                        <ArrowUpRightIcon />
                                    </TraceIcon>
                                </TraceLine>
                            </a>
                        ))}
                    </Trace>
                </TraceCollapsibleContent>
            </TraceCollapsible>
        </Trace>
    );
}

function hostname(url: string): string {
    try {
        return new URL(url).hostname;
    } catch {
        return url;
    }
}
