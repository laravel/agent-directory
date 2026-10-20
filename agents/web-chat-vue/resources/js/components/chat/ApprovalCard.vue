<script setup lang="ts">
import { ShieldAlertIcon } from '@lucide/vue';
import type { PendingApproval } from '@laravel/converse-vue';
import { Button } from '@/components/ui/button';
import { CodeBlock, CodeBlockContent } from '@/components/ui/code-block';

/**
 * Pinned under the transcript while a tool waits for the user.
 */
defineProps<{
    approval: PendingApproval;
    isDeciding: boolean;
}>();

defineEmits<{
    approve: [id: string];
    reject: [id: string];
}>();
</script>

<template>
    <div
        class="sticky bottom-2 isolate z-50 mx-auto w-full max-w-2xl px-6 pt-2"
    >
        <div
            class="flex w-full flex-col gap-3 rounded-3xl bg-popover p-4 text-sm text-popover-foreground shadow-lg ring-1 ring-foreground/5 dark:ring-foreground/10"
        >
            <div class="flex items-start gap-2">
                <ShieldAlertIcon
                    class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                />
                <div class="flex flex-col gap-1">
                    <p class="font-medium">
                        Allow <span class="font-mono">{{ approval.tool }}</span>
                        to run?
                    </p>
                    <p class="text-muted-foreground">
                        {{
                            approval.reason ?? 'This tool needs your approval.'
                        }}
                    </p>
                </div>
            </div>
            <CodeBlock size="sm">
                <CodeBlockContent wrap class="max-h-40">{{
                    JSON.stringify(approval.arguments, null, 2)
                }}</CodeBlockContent>
            </CodeBlock>
            <div class="flex justify-end gap-2">
                <Button
                    variant="outline"
                    :disabled="isDeciding"
                    @click="$emit('reject', approval.id)"
                >
                    Deny
                </Button>
                <Button
                    :disabled="isDeciding"
                    @click="$emit('approve', approval.id)"
                >
                    Approve
                </Button>
            </div>
        </div>
    </div>
</template>
