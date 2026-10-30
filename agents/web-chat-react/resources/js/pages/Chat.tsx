import { Head, InfiniteScroll, router } from '@inertiajs/react';
import { Chat as ConverseChat } from '@laravel/converse-react';
import type { ChatPayload, ChatRenderProps } from '@laravel/converse-react';
import { useEffect, useState } from 'react';
import { ApprovalCard } from '@/components/chat/approval-card';
import { ChatMessage } from '@/components/chat/chat-message';
import { PromptForm } from '@/components/chat/prompt-form';
import { SiteHeader } from '@/components/chat/site-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    MessageScroller,
    MessageScrollerButton,
    MessageScrollerContent,
    MessageScrollerItem,
    MessageScrollerProvider,
    MessageScrollerViewport,
} from '@/components/ui/message-scroller';
import { TooltipProvider } from '@/components/ui/tooltip';
import type { Conversation } from '@/types';

const suggestions = [
    { label: 'Plan a weekend', prompt: 'Plan a weekend in Lisbon for me.' },
    {
        label: 'Check the weather',
        prompt: 'What is the weather in Tokyo this week?',
    },
    {
        label: "What's new in Laravel",
        prompt: 'Search the web for the latest Laravel release and summarize what is new.',
    },
    {
        label: 'Remember something',
        prompt: 'Remember that our team deploys on Laravel Cloud.',
    },
];

type ChatPageProps = {
    chat: ChatPayload;
    conversations: Conversation[];
};

export default function Chat({ chat, conversations }: ChatPageProps) {
    const title =
        conversations.find(({ id }) => id === chat.threadId)?.title ?? 'Chat';

    return (
        <TooltipProvider>
            <Head title={title} />
            <div className="flex h-svh flex-col">
                <SiteHeader
                    title={title}
                    conversations={conversations}
                    activeId={chat.threadId}
                />
                <ConverseChat
                    key={chat.threadId}
                    chat={chat}
                    anchorPrompts={false}
                    onFinish={() => router.reload({ only: ['conversations'] })}
                >
                    {(props) => <ChatBody {...props} />}
                </ConverseChat>
            </div>
        </TooltipProvider>
    );
}

function ChatBody({
    messages,
    streaming,
    error,
    errorCode,
    waitingUntil,
    decisions,
    can,
    send,
    approve,
    reject,
    retry,
    cancel,
    clearError,
    composer,
    isAwaitingContent,
    infiniteScrollProps,
}: ChatRenderProps) {
    const [isDeciding, setIsDeciding] = useState(false);
    const secondsToWait = useSecondsUntil(waitingUntil);

    function decide(decision: Promise<void>): void {
        setIsDeciding(true);
        void decision.finally(() => setIsDeciding(false));
    }

    const lastMessage = messages.at(-1);
    const pendingApproval = can.approve
        ? lastMessage?.approvals.find(({ id }) => !decisions[id])
        : undefined;

    return (
        <div className="mx-auto flex min-h-0 w-full flex-1 flex-col">
            {messages.length === 0 ? (
                <div className="flex flex-1 items-center justify-center p-6">
                    <Empty>
                        <EmptyHeader>
                            <EmptyTitle>What can I help with?</EmptyTitle>
                            <EmptyDescription>
                                Ask anything. It can check the weather, search
                                the web, and remember things for everyone.
                            </EmptyDescription>
                        </EmptyHeader>
                        <EmptyContent>
                            <div className="flex flex-wrap justify-center gap-2">
                                {suggestions.map((suggestion) => (
                                    <Button
                                        key={suggestion.label}
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            void send(suggestion.prompt)
                                        }
                                    >
                                        {suggestion.label}
                                    </Button>
                                ))}
                            </div>
                        </EmptyContent>
                    </Empty>
                </div>
            ) : (
                <MessageScrollerProvider autoScroll>
                    <MessageScroller className="flex-1">
                        <MessageScrollerViewport preserveScrollOnPrepend>
                            <MessageScrollerContent className="mx-auto w-full max-w-2xl px-6 py-6">
                                <InfiniteScroll
                                    {...infiniteScrollProps!}
                                    className="flex flex-col gap-6"
                                    loading={
                                        <p className="mx-auto text-xs text-muted-foreground">
                                            Loading older messages…
                                        </p>
                                    }
                                >
                                    {messages.map((message) => (
                                        <MessageScrollerItem
                                            key={message.id}
                                            messageId={message.id}
                                            scrollAnchor={
                                                message.role === 'user'
                                            }
                                        >
                                            <ChatMessage
                                                message={message}
                                                isAwaitingContent={isAwaitingContent(
                                                    message,
                                                )}
                                                onRetry={
                                                    can.retry &&
                                                    message.id ===
                                                        lastMessage?.id
                                                        ? () => void retry()
                                                        : undefined
                                                }
                                            />
                                        </MessageScrollerItem>
                                    ))}
                                </InfiniteScroll>
                            </MessageScrollerContent>
                            {pendingApproval && (
                                <ApprovalCard
                                    approval={pendingApproval}
                                    isDeciding={isDeciding || streaming}
                                    onApprove={(id) => decide(approve(id))}
                                    onReject={(id) => decide(reject(id))}
                                />
                            )}
                        </MessageScrollerViewport>
                        <MessageScrollerButton />
                    </MessageScroller>
                </MessageScrollerProvider>
            )}

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-2 px-6 pb-6">
                {errorCode === 'rate_limited' && secondsToWait > 0 ? (
                    <Alert>
                        <AlertTitle>Slow down</AlertTitle>
                        <AlertDescription>
                            Your message sends in {secondsToWait}{' '}
                            {secondsToWait === 1 ? 'second' : 'seconds'}.
                        </AlertDescription>
                    </Alert>
                ) : (
                    error && (
                        <Alert
                            variant="destructive"
                            className="cursor-pointer"
                            onClick={clearError}
                        >
                            <AlertTitle>Request failed</AlertTitle>
                            <AlertDescription>{error}</AlertDescription>
                        </Alert>
                    )
                )}
                <PromptForm
                    draft={composer.draft}
                    files={composer.files}
                    rejectedFiles={composer.rejectedFiles}
                    accept={composer.accept}
                    isBusy={streaming}
                    onDraftChange={composer.setDraft}
                    onAddFiles={composer.addFiles}
                    onRemoveFile={composer.removeFile}
                    onSubmit={() => composer.submit()}
                    onStop={() => void cancel()}
                />
            </div>
        </div>
    );
}

/**
 * The whole seconds left until the given time, ticking down once a second.
 */
function useSecondsUntil(until: number | null): number {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        if (until === null) {
            return;
        }

        setNow(Date.now());

        const timer = setInterval(() => setNow(Date.now()), 1000);

        return () => clearInterval(timer);
    }, [until]);

    return until === null ? 0 : Math.max(0, Math.ceil((until - now) / 1000));
}
