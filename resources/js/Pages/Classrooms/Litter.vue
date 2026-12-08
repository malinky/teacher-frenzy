<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import ClassroomScene from '@/Components/ClassroomScene.vue';
import Confetti from '@/Components/Confetti.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({ classroom: Object, best: Number });

const GAME_SECONDS = 30;
const LIFETIME = 2500;
const LITTER = ['🍌', '📄', '🧃', '🍎', '🥤', '🍬', '🧻', '🍪'];

const state = ref('ready'); // ready | playing | over
const timeLeft = ref(GAME_SECONDS);
const score = ref(0);
const spawned = ref(0);
const pieces = ref([]); // { id, emoji, x, y, pet, flying, oops }
const previousBest = ref(props.best);

let nextId = 1;
let spawnTimer;
let clock;
let endsAt;
const timers = new Set();

const later = (fn, ms) => {
    const t = setTimeout(() => {
        timers.delete(t);
        fn();
    }, ms);
    timers.add(t);
};

const stopAll = () => {
    clearTimeout(spawnTimer);
    clearInterval(clock);
    timers.forEach(clearTimeout);
    timers.clear();
};

onBeforeUnmount(stopAll);

const remove = (id) => (pieces.value = pieces.value.filter((p) => p.id !== id));

const spawn = () => {
    if (state.value !== 'playing') return;

    const petShowing = pieces.value.some((p) => p.pet);
    const pet = !petShowing && Math.random() < 0.15;
    const piece = {
        id: nextId++,
        emoji: pet ? props.classroom.emoji : LITTER[Math.floor(Math.random() * LITTER.length)],
        x: 4 + Math.random() * 80,
        y: 32 + Math.random() * 52,
        pet,
        flying: false,
    };
    if (!pet) spawned.value++;
    pieces.value.push(piece);
    later(() => {
        const still = pieces.value.find((p) => p.id === piece.id);
        if (still && !still.flying) remove(piece.id);
    }, pet ? 3000 : LIFETIME);

    // Litter appears faster as time runs out: from about 1.1s down to 0.45s.
    const progress = 1 - timeLeft.value / GAME_SECONDS;
    spawnTimer = setTimeout(spawn, 1100 - progress * 650);
};

const start = () => {
    stopAll();
    pieces.value = [];
    score.value = 0;
    spawned.value = 0;
    timeLeft.value = GAME_SECONDS;
    previousBest.value = props.best;
    state.value = 'playing';
    say('Ready, steady, tidy!');
    endsAt = Date.now() + GAME_SECONDS * 1000;
    clock = setInterval(() => {
        timeLeft.value = Math.max(0, (endsAt - Date.now()) / 1000);
        if (timeLeft.value <= 0) end();
    }, 100);
    later(spawn, 600);
};

const end = () => {
    stopAll();
    state.value = 'over';
    pieces.value = [];
    say(
        score.value > previousBest.value
            ? `New best! You picked up ${score.value} pieces of litter!`
            : `Time's up! You picked up ${score.value} pieces of litter!`,
    );
    router.post(
        route('classrooms.results.store', props.classroom.id),
        { game: 'litter', score: score.value, total: Math.max(spawned.value, score.value, 1) },
        { preserveState: true, preserveScroll: true },
    );
};

const tap = (piece) => {
    if (state.value !== 'playing' || piece.flying) return;

    if (piece.pet) {
        score.value = Math.max(0, score.value - 1);
        piece.oops = true;
        say('Not the class pet!');
        later(() => remove(piece.id), 600);
        return;
    }

    score.value++;
    piece.flying = true; // CSS moves it into the bin
    later(() => remove(piece.id), 450);
};

const newBest = computed(() => state.value === 'over' && score.value > previousBest.value);
const barWidth = computed(() => (timeLeft.value / GAME_SECONDS) * 100 + '%');
</script>

<template>
    <Head :title="`Pick Up the Litter - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Pick Up the Litter 🗑️" :back="route('classrooms.show', classroom.id)">
                <span class="rounded-full bg-white px-4 py-2 text-xl font-extrabold shadow">🏆 Best: {{ Math.max(best, score) }}</span>
            </ClassHeader>
        </template>

        <p class="mb-4 text-xl font-bold text-stone-600">
            Tap the litter to put it in the bin before it disappears. Don't tap the class pet {{ classroom.emoji }}!
        </p>

        <div class="mb-3 h-5 overflow-hidden rounded-full bg-white shadow-inner">
            <div
                class="h-full rounded-full transition-[width] duration-100"
                :class="timeLeft > 10 ? 'bg-emerald-400' : timeLeft > 5 ? 'bg-amber-400' : 'bg-rose-500'"
                :style="{ width: barWidth }"
            />
        </div>

        <ClassroomScene :classroom="classroom" class="aspect-[16/10] w-full">
            <button
                v-for="piece in pieces"
                :key="piece.id"
                type="button"
                class="absolute flex h-20 w-20 items-center justify-center text-6xl transition-all ease-in"
                :class="[
                    piece.flying ? 'duration-[400ms]' : 'animate-pop',
                    piece.pet && !piece.oops ? 'animate-wiggle' : '',
                ]"
                :style="piece.flying
                    ? { left: '90%', top: '82%', transform: 'scale(0.2) rotate(360deg)', opacity: 0.4 }
                    : { left: piece.x + '%', top: piece.y + '%' }"
                @pointerdown.prevent="tap(piece)"
            >
                {{ piece.emoji }}
                <span v-if="piece.oops" class="absolute -top-6 animate-pop rounded-full bg-rose-500 px-2 text-xl font-extrabold text-white">−1</span>
            </button>

            <div class="absolute bottom-[3%] right-[3%] flex flex-col items-center">
                <span class="text-7xl">🗑️</span>
                <span :key="score" class="animate-pop rounded-full bg-white px-3 text-2xl font-extrabold shadow">{{ score }}</span>
            </div>

            <div v-if="state !== 'playing'" class="absolute inset-0 z-20 flex items-center justify-center bg-black/30 p-4">
                <div class="animate-pop rounded-3xl bg-white p-6 text-center shadow-2xl sm:p-8">
                    <template v-if="state === 'ready'">
                        <p class="text-7xl">🍌📄🧃</p>
                        <h2 class="mt-2 text-3xl font-extrabold">Messy classroom!</h2>
                        <p class="text-xl text-stone-600">You have {{ GAME_SECONDS }} seconds.</p>
                    </template>
                    <template v-else>
                        <p class="text-7xl">{{ newBest ? '🏆' : '🗑️' }}</p>
                        <h2 class="mt-2 text-3xl font-extrabold">{{ newBest ? 'New best score!' : "Time's up!" }}</h2>
                        <p class="text-2xl">You picked up <b class="text-emerald-600">{{ score }}</b> pieces of litter</p>
                    </template>
                    <BigButton class="mt-5" colour="bg-emerald-500 hover:bg-emerald-600" @click="start">
                        {{ state === 'ready' ? 'Start! 🏁' : 'Play again 🔁' }}
                    </BigButton>
                </div>
            </div>
        </ClassroomScene>

        <Confetti v-if="newBest" />
    </AuthenticatedLayout>
</template>
