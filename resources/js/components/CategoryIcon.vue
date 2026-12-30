<script setup lang="ts">
import {
    CakeSlice,
    ChefHat,
    Coffee,
    Cookie,
    Croissant,
    EggFried,
    Flame,
    IceCreamBowl,
    Martini,
    Pizza,
    Salad,
    Sandwich,
    Soup,
    Utensils,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';

const props = defineProps<{
    name?: string | null;
    class?: string;
}>();

const map: Record<string, Component> = {
    cookie: Cookie,
    'cake-slice': CakeSlice,
    croissant: Croissant,
    'ice-cream-bowl': IceCreamBowl,
    utensils: Utensils,
    'egg-fried': EggFried,
    martini: Martini,
    salad: Salad,
    soup: Soup,
    flame: Flame,
    coffee: Coffee,
    pizza: Pizza,
    sandwich: Sandwich,
    'chef-hat': ChefHat,
};

const iconComponent = computed(() => map[props.name ?? 'utensils'] ?? Utensils);
</script>

<template>
    <component :is="iconComponent" :class="props.class ?? 'h-4 w-4'" />
</template>
