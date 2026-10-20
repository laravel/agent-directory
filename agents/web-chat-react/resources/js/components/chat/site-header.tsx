import { Form, Link, router } from '@inertiajs/react';
import { HistoryIcon, PlusIcon, Trash2Icon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import { chat as home } from '@/routes';
import chat from '@/routes/chat';
import type { Conversation } from '@/types';

export function SiteHeader({
    title,
    conversations,
    activeId,
}: {
    title: string;
    conversations: Conversation[];
    activeId: string | null;
}) {
    /**
     * Inertia's Link cannot reset a scroll prop, so visits reset the paged
     * transcript themselves and a conversation never merges another's pages.
     */
    function open(id: string): void {
        router.visit(chat.show(id), { reset: ['chat.messages'] });
    }

    function destroy(id: string): void {
        router.delete(chat.destroy(id).url, {
            reset: id === activeId ? ['chat.messages'] : [],
            preserveScroll: true,
        });
    }

    return (
        <header className="flex items-center justify-between gap-2 px-6 py-3">
            <Link
                href={home()}
                className="min-w-0 truncate text-sm font-medium"
            >
                {title}
            </Link>
            <div className="flex shrink-0 items-center gap-2">
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label="History"
                        >
                            <HistoryIcon />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-72">
                        <DropdownMenuLabel>History</DropdownMenuLabel>
                        <DropdownMenuGroup className="max-h-80 overflow-y-auto">
                            {conversations.length === 0 && (
                                <p className="px-2 py-1.5 text-sm text-muted-foreground">
                                    No conversations yet.
                                </p>
                            )}
                            {conversations.map((conversation) => (
                                <DropdownMenuItem
                                    key={conversation.id}
                                    className={cn(
                                        'group/item pr-1',
                                        conversation.id === activeId &&
                                            'bg-accent text-accent-foreground',
                                    )}
                                    onSelect={() => open(conversation.id)}
                                >
                                    <span className="flex-1 truncate">
                                        {conversation.title}
                                    </span>
                                    <Button
                                        variant="ghost"
                                        size="icon-xs"
                                        aria-label={`Delete ${conversation.title}`}
                                        className="opacity-0 group-hover/item:opacity-100 group-focus/item:opacity-100"
                                        onClick={(event) => {
                                            event.stopPropagation();
                                            destroy(conversation.id);
                                        }}
                                    >
                                        <Trash2Icon />
                                    </Button>
                                </DropdownMenuItem>
                            ))}
                        </DropdownMenuGroup>
                    </DropdownMenuContent>
                </DropdownMenu>
                <Form
                    action={chat.new()}
                    options={{ reset: ['chat.messages'] }}
                >
                    <Button type="submit" variant="secondary">
                        <PlusIcon data-icon="inline-start" />
                        New Chat
                    </Button>
                </Form>
            </div>
        </header>
    );
}
