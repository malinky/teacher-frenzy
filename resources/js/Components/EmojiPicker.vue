<script setup>
const model = defineModel();
defineProps({ emojis: Array });
</script>

<template>
    <div class="grid grid-cols-6 gap-2 sm:grid-cols-8">
        <button
            v-for="emoji in emojis"
            :key="emoji"
            type="button"
            class="flex aspect-square items-center justify-center rounded-2xl text-4xl transition hover:scale-110"
            :class="model === emoji ? 'animate-pop bg-amber-200 ring-4 ring-amber-400' : 'bg-stone-100'"
            @click="model = emoji"
        >
            {{ emoji }}
        </button>
    </div>
</template>
