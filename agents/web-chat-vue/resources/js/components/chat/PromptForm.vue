<script setup lang="ts">
import { ArrowUpIcon, PaperclipIcon, SquareIcon } from '@lucide/vue';
import type { ChatRejectedFile } from '@laravel/converse-vue';
import { computed, useTemplateRef } from 'vue';
import FileChip from '@/components/chat/FileChip.vue';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
    InputGroupTextarea,
} from '@/components/ui/input-group';

const props = defineProps<{
    files: readonly File[];
    rejectedFiles: readonly ChatRejectedFile[];
    accept: string;
    isBusy: boolean;
}>();

const emit = defineEmits<{
    submit: [];
    stop: [];
    addFiles: [files: File[]];
    removeFile: [file: File];
}>();

const draft = defineModel<string>('draft', { required: true });

const fileInput = useTemplateRef('fileInput');

const canSubmit = computed(
    () => draft.value.trim() !== '' || props.files.length > 0,
);

function handleSubmit(): void {
    if (canSubmit.value && !props.isBusy) {
        emit('submit');
    }
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        handleSubmit();
    }
}

function handlePaste(event: ClipboardEvent): void {
    const files = Array.from(event.clipboardData?.files ?? []);

    // Without preventDefault, a pasted file's name lands in the draft as text.
    if (files.length > 0) {
        event.preventDefault();
        emit('addFiles', files);
    }
}

function handlePick(event: Event): void {
    const input = event.target as HTMLInputElement;

    emit('addFiles', Array.from(input.files ?? []));
    input.value = '';
}
</script>

<template>
    <form class="flex flex-col gap-1.5" @submit.prevent="handleSubmit">
        <InputGroup>
            <InputGroupAddon
                v-if="files.length > 0"
                align="block-start"
                class="flex-wrap pt-2.5"
            >
                <FileChip
                    v-for="(file, index) in files"
                    :key="`${file.name}-${index}`"
                    :name="file.name"
                    removable
                    @remove="emit('removeFile', file)"
                />
            </InputGroupAddon>
            <InputGroupTextarea
                v-model="draft"
                autofocus
                placeholder="Send a message…"
                class="max-h-48 p-3.5"
                @keydown="handleKeydown"
                @paste="handlePaste"
            />
            <InputGroupAddon align="block-end">
                <input
                    ref="fileInput"
                    type="file"
                    multiple
                    hidden
                    :accept="accept"
                    @change="handlePick"
                />
                <InputGroupButton
                    type="button"
                    size="icon-sm"
                    variant="ghost"
                    aria-label="Attach files"
                    @click="fileInput?.click()"
                >
                    <PaperclipIcon />
                </InputGroupButton>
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
                    :disabled="!canSubmit"
                >
                    <ArrowUpIcon />
                </InputGroupButton>
            </InputGroupAddon>
        </InputGroup>
        <p
            v-for="({ file, reason }, index) in rejectedFiles"
            :key="`${file.name}-${index}`"
            class="px-1 text-xs text-destructive"
        >
            {{ file.name }}: {{ reason }}
        </p>
    </form>
</template>
