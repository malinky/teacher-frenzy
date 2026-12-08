<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import Confetti from '@/Components/Confetti.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { Head } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({ classroom: Object });

const COLOURS = {
    red: '#ef4444',
    yellow: '#facc15',
    blue: '#3b82f6',
    white: '#ffffff',
    orange: '#fb923c',
    green: '#22c55e',
    purple: '#a855f7',
    pink: '#f9a8d4',
    'light blue': '#93c5fd',
    cream: '#fef3c7',
};

const PAINTS = ['red', 'yellow', 'blue', 'white'];

// Two paints (in alphabetical order) -> the colour they make.
const MIXES = {
    'red+yellow': 'orange',
    'blue+yellow': 'green',
    'blue+red': 'purple',
    'red+white': 'pink',
    'blue+white': 'light blue',
    'white+yellow': 'cream',
};

const CHALLENGES = ['orange', 'green', 'purple', 'pink', 'light blue'];

const mix = (a, b) => (a === b ? a : MIXES[[a, b].sort().join('+')]);

const shuffle = (list) => [...list].sort(() => Math.random() - 0.5);

const mode = ref('challenge'); // challenge | free
const pours = ref([]);
const targets = ref(shuffle(CHALLENGES));
const targetIndex = ref(0);
const mistakes = ref(0);
const bubbling = ref(false);
const finished = ref(false);
let timer;
onBeforeUnmount(() => clearTimeout(timer));
onMounted(() => say(`Can you make ${targets.value[0]}?`));

const target = computed(() => targets.value[targetIndex.value]);
const made = computed(() => (pours.value.length === 2 ? mix(...pours.value) : pours.value[0] ?? null));
const liquidColour = computed(() => (made.value ? COLOURS[made.value] : 'transparent'));
const stars = computed(() => (mistakes.value === 0 ? 3 : mistakes.value <= 2 ? 2 : 1));

const startChallenges = () => {
    mode.value = 'challenge';
    targets.value = shuffle(CHALLENGES);
    targetIndex.value = 0;
    mistakes.value = 0;
    finished.value = false;
    pours.value = [];
    say(`Can you make ${targets.value[0]}?`);
};

const freePlay = () => {
    mode.value = 'free';
    finished.value = false;
    pours.value = [];
    say('Mix any colours you like!');
};

const tipAway = () => {
    pours.value = [];
    bubbling.value = false;
};

const pour = (paint) => {
    if (bubbling.value) return;
    if (pours.value.length >= 2) {
        say('The beaker is full! Tip it away first.');
        return;
    }

    pours.value = [...pours.value, paint];

    if (pours.value.length === 1) {
        say(paint);
        return;
    }

    const result = made.value;

    if (mode.value === 'free') {
        bubbling.value = true;
        say(`${pours.value[0]} and ${pours.value[1]} make ${result}!`);
        timer = setTimeout(() => (bubbling.value = false), 1500);
        return;
    }

    if (result === target.value) {
        bubbling.value = true;
        say(`You made ${result}! Brilliant scientist!`);
        timer = setTimeout(() => {
            bubbling.value = false;
            pours.value = [];
            if (targetIndex.value + 1 >= targets.value.length) {
                finished.value = true;
                say('You made all the colours! Amazing!');
            } else {
                targetIndex.value++;
                say(`Now can you make ${target.value}?`);
            }
        }, 2200);
    } else {
        mistakes.value++;
        say(`Ooh, you made ${result}! Tip it away and try again.`);
    }
};
</script>

<template>
    <Head :title="`Colour Lab - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Colour Mixing Lab 🧪" :back="route('classrooms.show', classroom.id)">
                <BigButton
                    :colour="mode === 'challenge' ? 'bg-fuchsia-500 hover:bg-fuchsia-600' : 'bg-stone-400 hover:bg-stone-500'"
                    @click="startChallenges"
                >
                    🎯 Challenges
                </BigButton>
                <BigButton
                    :colour="mode === 'free' ? 'bg-fuchsia-500 hover:bg-fuchsia-600' : 'bg-stone-400 hover:bg-stone-500'"
                    @click="freePlay"
                >
                    🎨 Free play
                </BigButton>
            </ClassHeader>
        </template>

        <div class="grid items-center gap-8 md:grid-cols-[1fr_auto_1fr]">
            <!-- The challenge -->
            <div class="text-center">
                <template v-if="mode === 'challenge'">
                    <p class="text-2xl font-bold text-stone-500">Challenge {{ targetIndex + 1 }} of {{ targets.length }}</p>
                    <p class="text-4xl font-extrabold">Make {{ target }}!</p>
                    <div
                        :key="target"
                        class="mx-auto mt-3 h-28 w-28 animate-pop rounded-full shadow-lg ring-8 ring-white"
                        :style="{ backgroundColor: COLOURS[target] }"
                    />
                </template>
                <template v-else>
                    <p class="text-4xl font-extrabold">Mix anything!</p>
                    <p class="font-hand text-2xl text-stone-500">What colours can you make?</p>
                </template>
            </div>

            <!-- The beaker -->
            <div class="flex flex-col items-center">
                <div class="relative h-72 w-52 overflow-hidden rounded-b-[3rem] rounded-t-md border-8 border-t-0 border-white bg-white/40 shadow-xl backdrop-blur">
                    <div
                        class="absolute inset-x-0 bottom-0 transition-all duration-700"
                        :style="{ height: pours.length * 40 + '%', backgroundColor: liquidColour }"
                    />
                    <template v-if="bubbling">
                        <span
                            v-for="n in 8"
                            :key="n"
                            class="bubble absolute bottom-4 text-3xl"
                            :style="{ left: n * 11 + '%', animationDelay: n * 0.12 + 's' }"
                        >
                            🫧
                        </span>
                    </template>
                    <!-- measuring lines -->
                    <div class="absolute left-2 top-1/4 h-0.5 w-6 bg-stone-300" />
                    <div class="absolute left-2 top-1/2 h-0.5 w-6 bg-stone-300" />
                    <div class="absolute left-2 top-3/4 h-0.5 w-6 bg-stone-300" />
                </div>

                <p class="mt-3 h-10 text-3xl font-extrabold capitalize" :style="{ color: made && made !== 'white' ? COLOURS[made] : '#78716c' }">
                    {{ pours.length === 2 ? `${made}!` : pours.length === 1 ? `${made} + …` : 'Empty' }}
                </p>

                <BigButton v-if="pours.length && !bubbling" class="mt-2" colour="bg-stone-500 hover:bg-stone-600" @click="tipAway">
                    🧪 Tip it away
                </BigButton>
            </div>

            <!-- Paint pots -->
            <div class="grid grid-cols-4 gap-3 md:grid-cols-2">
                <button
                    v-for="paint in PAINTS"
                    :key="paint"
                    type="button"
                    class="flex flex-col items-center rounded-3xl bg-white p-3 shadow-lg transition active:scale-90 disabled:opacity-50"
                    :disabled="pours.length >= 2 || bubbling"
                    @click="pour(paint)"
                >
                    <span
                        class="h-16 w-16 rounded-b-2xl rounded-t-md border-4 border-stone-200 shadow-inner"
                        :style="{ backgroundColor: COLOURS[paint] }"
                    />
                    <span class="mt-1 text-xl font-extrabold capitalize">{{ paint }}</span>
                </button>
            </div>
        </div>

        <template v-if="finished">
            <Confetti />
            <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4">
                <div class="animate-pop rounded-3xl bg-white p-8 text-center shadow-2xl">
                    <p class="text-7xl">🧪🌈</p>
                    <h2 class="mt-2 text-4xl font-extrabold">Colour expert!</h2>
                    <p class="mt-2 text-5xl">
                        <span v-for="n in 3" :key="n" :class="n <= stars ? '' : 'opacity-20 grayscale'">⭐</span>
                    </p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <BigButton colour="bg-fuchsia-500 hover:bg-fuchsia-600" @click="startChallenges">Play again 🔁</BigButton>
                        <BigButton colour="bg-sky-500 hover:bg-sky-600" @click="freePlay">Free play 🎨</BigButton>
                    </div>
                </div>
            </div>
        </template>
    </AuthenticatedLayout>
</template>

<style scoped>
.bubble {
    animation: rise-up 1.4s ease-out forwards;
    opacity: 0;
}

@keyframes rise-up {
    0% { transform: translateY(0) scale(0.6); opacity: 0; }
    20% { opacity: 1; }
    100% { transform: translateY(-260px) scale(1.2); opacity: 0; }
}
</style>
