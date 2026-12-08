<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    colour: { type: String, default: 'bg-pink-500 hover:bg-pink-600' },
    type: { type: String, default: 'button' },
    href: { type: String, default: null },
});
</script>

<template>
    <component
        :is="href ? Link : 'button'"
        :href="href"
        :type="href ? null : type"
        class="inline-flex items-center justify-center gap-2 rounded-2xl border-b-4 border-black/20 px-6 py-3 text-xl font-extrabold text-white shadow-md transition active:translate-y-0.5 active:border-b-2 disabled:opacity-50"
        :class="colour"
    >
        <slot />
    </component>
</template>
