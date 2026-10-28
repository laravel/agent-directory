import type { ChatFilePart } from '@laravel/converse-react';
import { FileChip } from '@/components/chat/file-chip';

/**
 * A just-sent file links to an object URL and a stored one to a signed link,
 * so images preview in place and anything else opens in a new tab.
 */
export function FilesPart({ files }: { files: ChatFilePart[] }) {
    if (files.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap justify-end gap-2 self-end">
            {files.map((file, index) =>
                file.url && file.mediaType?.startsWith('image/') ? (
                    <a
                        key={`${file.filename}-${index}`}
                        href={file.url}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <img
                            src={file.url}
                            alt={file.filename}
                            className="size-24 rounded-lg border object-cover"
                        />
                    </a>
                ) : (
                    <FileChip
                        key={`${file.filename}-${index}`}
                        name={file.filename}
                        href={file.url}
                    />
                ),
            )}
        </div>
    );
}
