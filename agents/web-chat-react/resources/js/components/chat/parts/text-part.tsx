import { renderStreamingMarkdown } from '@laravel/converse-react';

/**
 * Converse escapes the text before rendering it, and closes any markdown a
 * stream leaves open, so the HTML is safe to set while it streams.
 */
export function TextPart({ text }: { text: string }) {
    return (
        <div
            className="typeset typeset-docs"
            dangerouslySetInnerHTML={{ __html: renderStreamingMarkdown(text) }}
        />
    );
}
