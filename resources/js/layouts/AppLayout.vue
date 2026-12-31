<script setup lang="ts">
import CoreAppLayout, { type BreadcrumbItem } from '@core/layouts/AppLayout.vue';

defineProps<{
    title?: string;
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <CoreAppLayout :title="title" :breadcrumbs="breadcrumbs">
        <slot />
    </CoreAppLayout>
</template>
