<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ href: String, label: { type: String, default: 'Back' } });
</script>

<template>
    <Link
        :href="href"
        class="inline-flex h-16 items-center gap-2 rounded-2xl border-b-4 border-stone-300 bg-white px-5 text-2xl font-extrabold text-stone-600 shadow-md ring-2 ring-stone-200 transition hover:bg-stone-50 active:translate-y-0.5 active:border-b-2"
    >
        <span class="text-3xl">⬅️</span>
        {{ label }}
    </Link>
</template>
