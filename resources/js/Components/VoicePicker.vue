<script setup>
import { isFemale, say, voiceName, voices } from '@/lib/speech';
import { ref } from 'vue';

const open = ref(false);

const choose = (name) => {
    voiceName.value = name;
    say("Hello! I'm your teacher's helper.", { force: true });
};
</script>

<template>
    <div class="relative">
        <button
            type="button"
            class="rounded-full px-3 py-2 text-2xl hover:bg-white/10"
            title="Choose the voice"
            @click="open = !open"
        >
            🗣️
        </button>

        <div v-if="open" class="fixed inset-0 z-40" @click="open = false" />

        <div
            v-if="open"
            class="absolute right-0 z-50 mt-2 max-h-[70vh] w-72 overflow-y-auto rounded-2xl bg-white p-3 text-stone-700 shadow-2xl ring-4 ring-pink-200"
        >
            <p class="px-2 pb-2 text-lg font-extrabold">Choose a voice</p>
            <p v-if="!voices.length" class="px-2 text-stone-500">No voices found on this device.</p>

            <button
                type="button"
                class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left font-bold hover:bg-pink-50"
                :class="voiceName === '' ? 'bg-pink-100' : ''"
                @click="choose('')"
            >
                ✨ Pick for me
            </button>

            <button
                v-for="voice in voices"
                :key="voice.name"
                type="button"
                class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left hover:bg-pink-50"
                :class="voiceName === voice.name ? 'bg-pink-100 font-bold' : ''"
                @click="choose(voice.name)"
            >
                <span>{{ isFemale(voice) ? '👩' : '🙂' }}</span>
                <span class="flex-1 truncate">{{ voice.name }}</span>
                <span class="text-xs text-stone-400">{{ voice.lang }}</span>
            </button>
        </div>
    </div>
</template>
