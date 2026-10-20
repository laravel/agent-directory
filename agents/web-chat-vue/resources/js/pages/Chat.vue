<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Chat as ConverseChat } from '@laravel/converse-vue';
import type { ChatPayload } from '@laravel/converse-vue';
import { computed } from 'vue';
import ChatBody from '@/components/chat/ChatBody.vue';
import SiteHeader from '@/components/chat/SiteHeader.vue';
import { TooltipProvider } from '@/components/ui/tooltip';
import type { Conversation } from '@/types';

const props = defineProps<{
    chat: ChatPayload;
    conversations: Conversation[];
}>();

const title = computed(
    () =>
        props.conversations.find(({ id }) => id === props.chat.threadId)
            ?.title ?? 'Chat',
);

function refreshConversations(): void {
    router.reload({ only: ['conversations'] });
}
</script>

<template>
    <TooltipProvider>
        <Head :title="title" />
        <div class="flex h-svh flex-col">
            <SiteHeader
                :title="title"
                :conversations="conversations"
                :active-id="chat.threadId"
            />
            <ConverseChat
                :key="chat.threadId ?? undefined"
                v-slot="slotProps"
                :chat="chat"
                :anchor-prompts="false"
                :on-finish="refreshConversations"
            >
                <ChatBody :thread="slotProps" />
            </ConverseChat>
        </div>
    </TooltipProvider>
</template>
