<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ href: String, label: { type: String, default: 'Back' } });
</script>

<template>
    <Link
        :href="href"
        class="inline-flex items-center gap-1 rounded-full bg-white px-4 py-2 font-bold text-stone-600 shadow ring-2 ring-stone-200 hover:bg-stone-50"
    >
        ⬅️ {{ label }}
    </Link>
</template>
