<script setup>
defineProps({ classroom: Object, sparkly: Boolean });
</script>

<template>
    <div class="relative select-none overflow-hidden rounded-3xl shadow-xl ring-8 ring-amber-700/70">
        <!-- Wall -->
        <div class="absolute inset-x-0 top-0 h-[28%] bg-sky-100">
            <div class="chalk absolute left-1/2 top-[15%] h-[65%] w-[40%] -translate-x-1/2 rounded-lg border-4 border-amber-800" />
            <span class="absolute left-[6%] top-[20%] text-4xl">🕰️</span>
            <span class="absolute right-[6%] top-[18%] text-4xl">🪟</span>
            <span class="absolute left-1/2 top-[30%] -translate-x-1/2 font-hand text-2xl text-white/90">{{ classroom.name }} {{ classroom.emoji }}</span>
        </div>
        <!-- Floor -->
        <div
            class="absolute inset-x-0 bottom-0 top-[28%]"
            style="background: repeating-linear-gradient(90deg, #e9c08a 0 60px, #deb27a 60px 62px)"
        />
        <div v-if="sparkly" class="pointer-events-none absolute inset-0 animate-pulse bg-white/20" />
        <slot />
    </div>
</template>
