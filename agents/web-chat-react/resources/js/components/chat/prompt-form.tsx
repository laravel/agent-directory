import type { ChatRejectedFile } from '@laravel/converse-react';
import { ArrowUpIcon, PaperclipIcon, SquareIcon } from 'lucide-react';
import { useRef } from 'react';
import type { FormEvent } from 'react';
import { FileChip } from '@/components/chat/file-chip';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
    InputGroupTextarea,
} from '@/components/ui/input-group';

export function PromptForm({
    draft,
    files,
    rejectedFiles,
    accept,
    isBusy,
    onDraftChange,
    onAddFiles,
    onRemoveFile,
    onSubmit,
    onStop,
}: {
    draft: string;
    files: readonly File[];
    rejectedFiles: readonly ChatRejectedFile[];
    accept: string;
    isBusy: boolean;
    onDraftChange: (draft: string) => void;
    onAddFiles: (files: File[]) => void;
    onRemoveFile: (file: File) => void;
    onSubmit: () => void;
    onStop: () => void;
}) {
    const fileInput = useRef<HTMLInputElement>(null);
    const canSubmit = draft.trim() !== '' || files.length > 0;

    function handleSubmit(event?: FormEvent): void {
        event?.preventDefault();

        if (canSubmit && !isBusy) {
            onSubmit();
        }
    }

    return (
        <form onSubmit={handleSubmit} className="flex flex-col gap-1.5">
            <InputGroup>
                {files.length > 0 && (
                    <InputGroupAddon
                        align="block-start"
                        className="flex-wrap pt-2.5"
                    >
                        {files.map((file, index) => (
                            <FileChip
                                key={`${file.name}-${index}`}
                                name={file.name}
                                onRemove={() => onRemoveFile(file)}
                            />
                        ))}
                    </InputGroupAddon>
                )}
                <InputGroupTextarea
                    autoFocus
                    placeholder="Send a message…"
                    className="max-h-48 p-3.5"
                    value={draft}
                    onChange={(event) => onDraftChange(event.target.value)}
                    onPaste={(event) => {
                        // Without preventDefault, a pasted file's name lands in the draft as text.
                        if (event.clipboardData.files.length > 0) {
                            event.preventDefault();
                            onAddFiles(Array.from(event.clipboardData.files));
                        }
                    }}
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
                    <input
                        ref={fileInput}
                        type="file"
                        multiple
                        hidden
                        accept={accept}
                        onChange={(event) => {
                            onAddFiles(Array.from(event.target.files ?? []));
                            event.target.value = '';
                        }}
                    />
                    <InputGroupButton
                        type="button"
                        size="icon-sm"
                        variant="ghost"
                        aria-label="Attach files"
                        onClick={() => fileInput.current?.click()}
                    >
                        <PaperclipIcon />
                    </InputGroupButton>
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
                            disabled={!canSubmit}
                        >
                            <ArrowUpIcon />
                        </InputGroupButton>
                    )}
                </InputGroupAddon>
            </InputGroup>
            {rejectedFiles.map(({ file, reason }, index) => (
                <p
                    key={`${file.name}-${index}`}
                    className="px-1 text-xs text-destructive"
                >
                    {file.name}: {reason}
                </p>
            ))}
        </form>
    );
}
