import { ArrowUpIcon, SquareIcon } from 'lucide-react';
import type { FormEvent } from 'react';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
    InputGroupTextarea,
} from '@/components/ui/input-group';

export function PromptForm({
    draft,
    isBusy,
    onDraftChange,
    onSubmit,
    onStop,
}: {
    draft: string;
    isBusy: boolean;
    onDraftChange: (draft: string) => void;
    onSubmit: () => void;
    onStop: () => void;
}) {
    function handleSubmit(event?: FormEvent): void {
        event?.preventDefault();

        if (draft.trim() && !isBusy) {
            onSubmit();
        }
    }

    return (
        <form onSubmit={handleSubmit}>
            <InputGroup>
                <InputGroupTextarea
                    autoFocus
                    placeholder="Send a message…"
                    className="max-h-48 p-3.5"
                    value={draft}
                    onChange={(event) => onDraftChange(event.target.value)}
                    onKeyDown={(event) => {
                        if (
                            event.key === 'Enter' &&
                            !event.shiftKey &&
                            !event.nativeEvent.isComposing
                        ) {
                            event.preventDefault();
                            handleSubmit();
                        }
                    }}
                />
                <InputGroupAddon align="block-end">
                    {isBusy ? (
                        <InputGroupButton
                            type="button"
                            size="icon-sm"
                            variant="outline"
                            aria-label="Stop generating"
                            className="ml-auto"
                            onClick={onStop}
                        >
                            <SquareIcon />
                        </InputGroupButton>
                    ) : (
                        <InputGroupButton
                            type="submit"
                            size="icon-sm"
                            variant="default"
                            aria-label="Send message"
                            className="ml-auto"
                            disabled={!draft.trim()}
                        >
                            <ArrowUpIcon />
                        </InputGroupButton>
                    )}
                </InputGroupAddon>
            </InputGroup>
        </form>
    );
}
