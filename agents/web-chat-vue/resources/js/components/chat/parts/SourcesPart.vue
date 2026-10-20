<script setup lang="ts">
import { ArrowUpRightIcon, GlobeIcon } from '@lucide/vue';
import type { ChatMessage } from '@laravel/converse-vue';
import { computed } from 'vue';
import {
    Trace,
    TraceCollapsible,
    TraceCollapsibleContent,
    TraceCollapsibleTrigger,
    TraceIcon,
    TraceLine,
    TraceTitle,
} from '@/components/ui/trace';

const props = defineProps<{
    citations: ChatMessage['citations'];
}>();

const sources = computed(() =>
    props.citations.filter(
        (source, index, all) =>
            /^https?:\/\//.test(source.url) &&
            all.findIndex((other) => other.url === source.url) === index,
    ),
);

function hostname(url: string): string {
    try {
        return new URL(url).hostname;
    } catch {
        return url;
    }
}
</script>

<template>
    <Trace v-if="sources.length > 0">
        <TraceCollapsible>
            <TraceCollapsibleTrigger>
                <TraceLine>
                    <TraceIcon>
                        <GlobeIcon />
                    </TraceIcon>
                    <TraceTitle>
                        Used {{ sources.length }}
                        {{ sources.length === 1 ? 'source' : 'sources' }}
                    </TraceTitle>
                </TraceLine>
            </TraceCollapsibleTrigger>
            <TraceCollapsibleContent>
                <Trace>
                    <a
                        v-for="source in sources"
                        :key="source.url"
                        :href="source.url"
                        target="_blank"
                        rel="noreferrer"
                    >
                        <TraceLine>
                            <TraceIcon>
                                <GlobeIcon />
                            </TraceIcon>
                            <TraceTitle>
                                {{ source.title || hostname(source.url) }}
                                <span class="sr-only">
                                    (opens in a new tab)</span
                                >
                            </TraceTitle>
                            <TraceIcon>
                                <ArrowUpRightIcon />
                            </TraceIcon>
                        </TraceLine>
                    </a>
                </Trace>
            </TraceCollapsibleContent>
        </TraceCollapsible>
    </Trace>
</template>
