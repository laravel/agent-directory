<script setup lang="ts">
import { CheckIcon, CopyIcon, RefreshCcwIcon } from '@lucide/vue';
import { useTimeoutFn } from '@vueuse/core';
import { ref } from 'vue';
import MessageAction from '@/components/chat/MessageAction.vue';
import { MessageFooter } from '@/components/ui/message';

const props = defineProps<{
    text: string;
    onRetry?: () => void;
}>();

const isCopied = ref(false);

const { start: resetCopied } = useTimeoutFn(
    () => (isCopied.value = false),
    2000,
    { immediate: false },
);

function copy(): void {
    navigator.clipboard
        .writeText(props.text)
        .then(() => {
            isCopied.value = true;
            resetCopied();
        })
        .catch(() => {});
}
</script>

<template>
    <MessageFooter class="px-0">
        <MessageAction :label="isCopied ? 'Copied' : 'Copy'" @click="copy">
            <CheckIcon v-if="isCopied" />
            <CopyIcon v-else />
        </MessageAction>
        <MessageAction v-if="onRetry" label="Retry" @click="onRetry">
            <RefreshCcwIcon />
        </MessageAction>
    </MessageFooter>
</template>
