<script setup lang="ts">
import { ArrowUpIcon, SquareIcon } from '@lucide/vue';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
    InputGroupTextarea,
} from '@/components/ui/input-group';

const props = defineProps<{
    isBusy: boolean;
}>();

const emit = defineEmits<{
    submit: [];
    stop: [];
}>();

const draft = defineModel<string>('draft', { required: true });

function handleSubmit(): void {
    if (draft.value.trim() && !props.isBusy) {
        emit('submit');
    }
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        handleSubmit();
    }
}
</script>

<template>
    <form @submit.prevent="handleSubmit">
        <InputGroup>
            <InputGroupTextarea
                v-model="draft"
                autofocus
                placeholder="Send a message…"
                class="max-h-48 p-3.5"
                @keydown="handleKeydown"
            />
            <InputGroupAddon align="block-end">
                <InputGroupButton
                    v-if="isBusy"
                    type="button"
                    size="icon-sm"
                    variant="outline"
                    aria-label="Stop generating"
                    class="ml-auto"
                    @click="emit('stop')"
                >
                    <SquareIcon />
                </InputGroupButton>
                <InputGroupButton
                    v-else
                    type="submit"
                    size="icon-sm"
                    variant="default"
                    aria-label="Send message"
                    class="ml-auto"
                    :disabled="!draft.trim()"
                >
                    <ArrowUpIcon />
                </InputGroupButton>
            </InputGroupAddon>
        </InputGroup>
    </form>
</template>
