import type { PendingApproval } from '@laravel/converse-react';
import { ShieldAlertIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { CodeBlock, CodeBlockContent } from '@/components/ui/code-block';

/**
 * Pinned under the transcript while a tool waits for the user.
 */
export function ApprovalCard({
    approval,
    isDeciding,
    onApprove,
    onReject,
}: {
    approval: PendingApproval;
    isDeciding: boolean;
    onApprove: (id: string) => void;
    onReject: (id: string) => void;
}) {
    return (
        <div className="sticky bottom-2 isolate z-50 mx-auto w-full max-w-2xl px-6 pt-2">
            <div className="flex w-full flex-col gap-3 rounded-3xl bg-popover p-4 text-sm text-popover-foreground shadow-lg ring-1 ring-foreground/5 dark:ring-foreground/10">
                <div className="flex items-start gap-2">
                    <ShieldAlertIcon className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                    <div className="flex flex-col gap-1">
                        <p className="font-medium">
                            Allow{' '}
                            <span className="font-mono">{approval.tool}</span>{' '}
                            to run?
                        </p>
                        <p className="text-muted-foreground">
                            {approval.reason ??
                                'This tool needs your approval.'}
                        </p>
                    </div>
                </div>
                <CodeBlock size="sm">
                    <CodeBlockContent wrap className="max-h-40">
                        {JSON.stringify(approval.arguments, null, 2)}
                    </CodeBlockContent>
                </CodeBlock>
                <div className="flex justify-end gap-2">
                    <Button
                        variant="outline"
                        disabled={isDeciding}
                        onClick={() => onReject(approval.id)}
                    >
                        Deny
                    </Button>
                    <Button
                        disabled={isDeciding}
                        onClick={() => onApprove(approval.id)}
                    >
                        Approve
                    </Button>
                </div>
            </div>
        </div>
    );
}
