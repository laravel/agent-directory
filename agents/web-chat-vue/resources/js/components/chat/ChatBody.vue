<script setup lang="ts">
import { InfiniteScroll } from '@inertiajs/vue3';
import type { ChatSlotProps } from '@laravel/converse-vue';
import { computed, onWatcherCleanup, ref, watch } from 'vue';
import ApprovalCard from '@/components/chat/ApprovalCard.vue';
import ChatMessage from '@/components/chat/ChatMessage.vue';
import PromptForm from '@/components/chat/PromptForm.vue';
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

const props = defineProps<{
    thread: ChatSlotProps;
}>();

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

const isDeciding = ref(false);

function decide(decision: Promise<void>): void {
    isDeciding.value = true;
    void decision.finally(() => (isDeciding.value = false));
}

const lastMessage = computed(() => props.thread.messages.at(-1));
const pendingApproval = computed(() =>
    props.thread.can.approve
        ? lastMessage.value?.approvals.find(
              ({ id }) => !props.thread.decisions[id],
          )
        : undefined,
);

const now = ref(Date.now());

watch(
    () => props.thread.waitingUntil,
    (until) => {
        if (until === null) {
            return;
        }

        now.value = Date.now();

        const timer = setInterval(() => (now.value = Date.now()), 1000);

        onWatcherCleanup(() => clearInterval(timer));
    },
    { immediate: true },
);

const secondsToWait = computed(() =>
    props.thread.waitingUntil === null
        ? 0
        : Math.max(
              0,
              Math.ceil((props.thread.waitingUntil - now.value) / 1000),
          ),
);
</script>

<template>
    <div class="mx-auto flex min-h-0 w-full flex-1 flex-col">
        <div
            v-if="thread.messages.length === 0"
            class="flex flex-1 items-center justify-center p-6"
        >
            <Empty>
                <EmptyHeader>
                    <EmptyTitle>What can I help with?</EmptyTitle>
                    <EmptyDescription>
                        Ask anything. It can check the weather, search the web,
                        and remember things for everyone.
                    </EmptyDescription>
                </EmptyHeader>
                <EmptyContent>
                    <div class="flex flex-wrap justify-center gap-2">
                        <Button
                            v-for="suggestion in suggestions"
                            :key="suggestion.label"
                            variant="outline"
                            size="sm"
                            @click="void thread.send(suggestion.prompt)"
                        >
                            {{ suggestion.label }}
                        </Button>
                    </div>
                </EmptyContent>
            </Empty>
        </div>

        <MessageScrollerProvider v-else auto-scroll>
            <MessageScroller class="flex-1">
                <MessageScrollerViewport preserve-scroll-on-prepend>
                    <MessageScrollerContent
                        class="mx-auto w-full max-w-2xl px-6 py-6"
                    >
                        <InfiniteScroll
                            v-bind="thread.infiniteScrollProps!"
                            class="flex flex-col gap-6"
                        >
                            <template #loading>
                                <p
                                    class="mx-auto text-xs text-muted-foreground"
                                >
                                    Loading older messages…
                                </p>
                            </template>
                            <MessageScrollerItem
                                v-for="message in thread.messages"
                                :key="message.id"
                                :message-id="message.id"
                                :scroll-anchor="message.role === 'user'"
                            >
                                <ChatMessage
                                    :message="message"
                                    :is-awaiting-content="
                                        thread.isAwaitingContent(message)
                                    "
                                    :on-retry="
                                        thread.can.retry &&
                                        message.id === lastMessage?.id
                                            ? () => void thread.retry()
                                            : undefined
                                    "
                                />
                            </MessageScrollerItem>
                        </InfiniteScroll>
                    </MessageScrollerContent>
                    <ApprovalCard
                        v-if="pendingApproval"
                        :approval="pendingApproval"
                        :is-deciding="isDeciding || thread.streaming"
                        @approve="(id) => decide(thread.approve(id))"
                        @reject="(id) => decide(thread.reject(id))"
                    />
                </MessageScrollerViewport>
                <MessageScrollerButton />
            </MessageScroller>
        </MessageScrollerProvider>

        <div class="mx-auto flex w-full max-w-2xl flex-col gap-2 px-6 pb-6">
            <Alert
                v-if="thread.errorCode === 'rate_limited' && secondsToWait > 0"
            >
                <AlertTitle>Slow down</AlertTitle>
                <AlertDescription>
                    Your message sends in {{ secondsToWait }}
                    {{ secondsToWait === 1 ? 'second' : 'seconds' }}.
                </AlertDescription>
            </Alert>
            <Alert
                v-else-if="thread.error"
                variant="destructive"
                class="cursor-pointer"
                @click="thread.clearError"
            >
                <AlertTitle>Request failed</AlertTitle>
                <AlertDescription>{{ thread.error }}</AlertDescription>
            </Alert>
            <PromptForm
                v-model:draft="thread.composer.draft"
                :files="thread.composer.files"
                :rejected-files="thread.composer.rejectedFiles"
                :accept="thread.composer.accept"
                :is-busy="thread.streaming"
                @add-files="thread.composer.addFiles"
                @remove-file="thread.composer.removeFile"
                @submit="thread.composer.submit()"
                @stop="void thread.cancel()"
            />
        </div>
    </div>
</template>
