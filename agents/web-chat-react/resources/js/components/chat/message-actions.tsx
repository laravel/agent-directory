import { CheckIcon, CopyIcon, RefreshCcwIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { MessageFooter } from '@/components/ui/message';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

export function MessageActions({
    text,
    onRetry,
}: {
    text: string;
    onRetry?: () => void;
}) {
    const [isCopied, setIsCopied] = useState(false);

    useEffect(() => {
        if (!isCopied) {
            return;
        }

        const timeout = setTimeout(() => setIsCopied(false), 2000);

        return () => clearTimeout(timeout);
    }, [isCopied]);

    return (
        <MessageFooter className="px-0">
            <MessageAction
                label={isCopied ? 'Copied' : 'Copy'}
                onClick={() => {
                    navigator.clipboard
                        .writeText(text)
                        .then(() => setIsCopied(true))
                        .catch(() => {});
                }}
            >
                {isCopied ? <CheckIcon /> : <CopyIcon />}
            </MessageAction>
            {onRetry && (
                <MessageAction label="Retry" onClick={onRetry}>
                    <RefreshCcwIcon />
                </MessageAction>
            )}
        </MessageFooter>
    );
}

function MessageAction({
    label,
    children,
    ...props
}: ComponentProps<typeof Button> & { label: string }) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label={label}
                    {...props}
                >
                    {children}
                </Button>
            </TooltipTrigger>
            <TooltipContent>
                <p>{label}</p>
            </TooltipContent>
        </Tooltip>
    );
}
