<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="chalk w-full rounded-3xl border-8 border-amber-700 px-6 py-5 text-center text-white shadow-xl sm:max-w-md">
            <ApplicationLogo class="justify-center" />
            <p class="mt-1 font-hand text-xl text-white/80">Class is about to start!</p>
        </div>

        <div class="mt-6 w-full rounded-3xl bg-white px-6 py-6 shadow-xl ring-4 ring-pink-200 sm:max-w-md">
            <slot />
        </div>

        <div class="mt-6 flex gap-3 text-4xl">
            <span class="animate-float inline-block">🐼</span>
            <span class="animate-float inline-block [animation-delay:.3s]">✏️</span>
            <span class="animate-float inline-block [animation-delay:.6s]">⭐</span>
            <span class="animate-float inline-block [animation-delay:.9s]">📚</span>
        </div>
    </div>
</template>
