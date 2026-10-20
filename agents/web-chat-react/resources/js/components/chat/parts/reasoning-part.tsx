import { useState } from 'react';
import { TextPart } from '@/components/chat/parts/text-part';
import { StatusIcon } from '@/components/chat/status-icon';
import {
    TraceCollapsible,
    TraceCollapsibleContent,
    TraceCollapsibleTrigger,
    TraceIcon,
    TraceLine,
    TraceTitle,
} from '@/components/ui/trace';

export function ReasoningPart({
    text,
    isRunning,
}: {
    text: string;
    isRunning: boolean;
}) {
    const [isOpen, setIsOpen] = useState<boolean>();
    const status = isRunning ? 'running' : undefined;

    // Open while the model thinks, then close, unless the person toggled it.
    return (
        <TraceCollapsible open={isOpen ?? isRunning} onOpenChange={setIsOpen}>
            <TraceCollapsibleTrigger>
                <TraceLine status={status}>
                    <TraceIcon>
                        <StatusIcon status={status} />
                    </TraceIcon>
                    <TraceTitle>
                        {isRunning ? 'Thinking' : 'Thought'}
                    </TraceTitle>
                </TraceLine>
            </TraceCollapsibleTrigger>
            <TraceCollapsibleContent className="[&_.typeset]:text-muted-foreground">
                <TextPart text={text} />
            </TraceCollapsibleContent>
        </TraceCollapsible>
    );
}
