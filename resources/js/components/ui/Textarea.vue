<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { HTMLAttributes } from 'vue';
import { ref } from 'vue';

const props = defineProps<{
    defaultValue?: string | null;
    modelValue?: string | null;
    class?: HTMLAttributes['class'];
}>();

const emits = defineEmits<{
    (e: 'update:modelValue', payload: string): void;
}>();

const textareaEl = ref<HTMLTextAreaElement | null>(null);

function handleInput(event: Event) {
    emits('update:modelValue', (event.target as HTMLTextAreaElement).value);
}

defineExpose({
    focus: () => textareaEl.value?.focus(),
    blur: () => textareaEl.value?.blur(),
    el: textareaEl,
});
</script>

<template>
    <textarea
        ref="textareaEl"
        :value="modelValue ?? defaultValue ?? ''"
        :class="
            cn(
                'flex min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm',
                props.class,
            )
        "
        @input="handleInput"
    />
</template>
