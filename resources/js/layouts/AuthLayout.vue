<script setup lang="ts">
import CoreAuthLayout from '@core/layouts/AuthLayout.vue';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <CoreAuthLayout :title="title" :description="description">
        <slot />
    </CoreAuthLayout>
</template>
