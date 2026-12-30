<script setup lang="ts">
import { cn } from '@/lib/utils';
import { X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
    open: boolean;
    title?: string;
    description?: string;
    class?: HTMLAttributes['class'];
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();
</script>

<template>
    <DialogRoot :open="props.open" @update:open="(v) => emit('update:open', v)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-black/50 data-[state=open]:animate-in data-[state=closed]:animate-out" />
            <DialogContent
                :class="
                    cn(
                        'fixed left-1/2 top-1/2 z-50 max-h-[90dvh] w-[calc(100%-2rem)] max-w-lg -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-xl border border-border bg-background p-6 shadow-lg',
                        props.class,
                    )
                "
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="space-y-1">
                        <DialogTitle v-if="props.title" class="text-lg font-semibold leading-none tracking-tight">
                            {{ props.title }}
                        </DialogTitle>
                        <DialogDescription v-if="props.description" class="text-sm text-muted-foreground">
                            {{ props.description }}
                        </DialogDescription>
                    </div>
                    <DialogClose
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground"
                        aria-label="Close"
                    >
                        <X class="h-4 w-4" />
                    </DialogClose>
                </div>
                <div class="mt-4">
                    <slot />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
