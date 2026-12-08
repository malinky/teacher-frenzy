<script setup>
import { say } from '@/lib/speech';
import { computed } from 'vue';

const props = defineProps({
    sheet: Object, // { pupil, items: [{ picture, written, correct, is_correct }] }
    marks: Array, // true = tick, false = cross, null = not marked
    checked: Boolean,
    game: String,
});

const emit = defineEmits(['mark']);

const pupilScore = computed(() => props.sheet.items.filter((i) => i.is_correct).length);
const total = computed(() => props.sheet.items.length);

const sticker = computed(() => {
    if (pupilScore.value === total.value) return { text: 'Super! 🌟', bg: 'bg-amber-300' };
    if (pupilScore.value >= total.value - 1) return { text: 'Good try! 👍', bg: 'bg-sky-300' };
    return { text: 'Keep practising 💪', bg: 'bg-pink-300' };
});

const speak = (item) => {
    say(props.game === 'maths' ? item.written.replace('+', 'plus').replace('−', 'take away') : item.correct);
};
</script>

<template>
    <div class="lined-paper relative rounded-3xl p-6 pl-20 shadow-xl ring-1 ring-stone-200 sm:p-8 sm:pl-24">
        <p class="font-hand text-3xl leading-[48px] text-stone-500">
            Name: <span class="text-4xl text-sky-800">{{ sheet.pupil.name }}</span>
        </p>
        <p class="mb-4 font-hand text-2xl leading-[48px] text-stone-400">
            {{ game === 'maths' ? 'My sums' : 'My spellings' }}
        </p>

        <ol class="space-y-5">
            <li
                v-for="(item, i) in sheet.items"
                :key="i"
                class="flex flex-wrap items-center gap-4 rounded-2xl p-2 transition"
                :class="checked ? (marks[i] === item.is_correct ? 'bg-emerald-100/80' : 'bg-orange-100/80') : ''"
            >
                <button
                    v-if="item.picture"
                    type="button"
                    class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-white text-6xl shadow"
                    title="Hear the word"
                    @click="speak(item)"
                >
                    {{ item.picture }}
                </button>

                <span
                    class="min-w-28 font-hand text-5xl text-sky-900 sm:text-6xl"
                    :class="game === 'maths' ? 'tracking-wide' : 'tracking-wider'"
                    @click="game === 'maths' && speak(item)"
                >
                    {{ item.written }}
                </span>

                <span
                    v-if="marks[i] !== null"
                    :key="'mark' + marks[i]"
                    class="animate-pop font-hand text-6xl font-bold text-red-600"
                >
                    {{ marks[i] ? '✓' : '✗' }}
                </span>

                <div v-if="!checked" class="ml-auto flex gap-2">
                    <button
                        type="button"
                        class="h-16 w-16 rounded-2xl border-b-4 text-4xl shadow transition active:scale-90"
                        :class="marks[i] === true ? 'border-emerald-700 bg-emerald-400' : 'border-stone-200 bg-white hover:bg-emerald-50'"
                        title="Right"
                        @click="emit('mark', i, true)"
                    >
                        ✔️
                    </button>
                    <button
                        type="button"
                        class="h-16 w-16 rounded-2xl border-b-4 text-4xl shadow transition active:scale-90"
                        :class="marks[i] === false ? 'border-rose-700 bg-rose-400' : 'border-stone-200 bg-white hover:bg-rose-50'"
                        title="Wrong"
                        @click="emit('mark', i, false)"
                    >
                        ❌
                    </button>
                </div>

                <div v-else class="ml-auto animate-rise text-right text-xl font-bold">
                    <template v-if="marks[i] === item.is_correct">
                        <span class="text-emerald-700">Good marking! 👏</span>
                    </template>
                    <template v-else-if="item.is_correct">
                        <span class="text-orange-700">Oops, that one was right!</span>
                    </template>
                    <template v-else>
                        <span class="text-orange-700">Oops! It should be</span>
                        <span class="block font-hand text-3xl text-emerald-700">{{ item.correct }}</span>
                    </template>
                </div>
            </li>
        </ol>

        <div
            v-if="checked"
            class="absolute -right-3 -top-5 rotate-12 animate-pop rounded-full px-5 py-4 text-center shadow-lg ring-4 ring-white"
            :class="sticker.bg"
        >
            <p class="text-3xl font-extrabold leading-none">{{ pupilScore }}/{{ total }}</p>
            <p class="font-bold leading-tight">{{ sticker.text }}</p>
        </div>
    </div>
</template>
