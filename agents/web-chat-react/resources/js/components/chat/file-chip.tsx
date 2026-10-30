import { FileIcon, XIcon } from 'lucide-react';

export function FileChip({
    name,
    href,
    onRemove,
}: {
    name: string;
    href?: string | null;
    onRemove?: () => void;
}) {
    const label = <span className="truncate">{name || 'Attachment'}</span>;

    return (
        <span className="inline-flex h-7 max-w-56 items-center gap-1.5 rounded-md border bg-background px-2 text-xs">
            <FileIcon className="size-3.5 shrink-0 text-muted-foreground" />
            {href ? (
                <a
                    href={href}
                    target="_blank"
                    rel="noreferrer"
                    className="truncate hover:underline"
                >
                    {label}
                </a>
            ) : (
                label
            )}
            {onRemove && (
                <button
                    type="button"
                    aria-label={`Remove ${name}`}
                    className="-mr-1 rounded-sm p-0.5 text-muted-foreground hover:text-foreground"
                    onClick={onRemove}
                >
                    <XIcon className="size-3" />
                </button>
            )}
        </span>
    );
}
