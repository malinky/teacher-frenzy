<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import ClassroomScene from '@/Components/ClassroomScene.vue';
import Confetti from '@/Components/Confetti.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({ classroom: Object });

const PLACES = [
    { key: 'shelf', emoji: '📚', name: 'Bookshelf', phrase: 'Onto the bookshelf!', bg: 'bg-sky-300', items: ['📚', '📖', '📕', '📓'] },
    { key: 'pot', emoji: '✏️', name: 'Pencil pot', phrase: 'Into the pencil pot!', bg: 'bg-amber-300', items: ['✏️', '🖍️', '🖊️', '✂️', '📏'] },
    { key: 'toys', emoji: '🧸', name: 'Toy box', phrase: 'Into the toy box!', bg: 'bg-pink-300', items: ['🧸', '🧩', '🪀', '⚽', '🎲'] },
    { key: 'bin', emoji: '🗑️', name: 'Bin', phrase: 'In the bin!', bg: 'bg-emerald-300', items: ['🍌', '🍎', '📄', '🧃'] },
    { key: 'lost', emoji: '🧦', name: 'Lost property', phrase: 'Lost property!', bg: 'bg-purple-300', items: ['🧦', '🧢', '🧤', '🧣'] },
];

const PER_PLACE = 2;

const shuffle = (list) => [...list].sort(() => Math.random() - 0.5);

const items = ref([]);
const selected = ref(null);
const mistakes = ref(0);
const startedAt = ref(null);
const seconds = ref(0);
const finished = ref(false);
const drag = ref(null); // { id, startX, startY, dx, dy, moved }
let clock;

const newRound = () => {
    // A 5 x 2 grid of floor spots, jiggled so it looks messy but nothing overlaps.
    const spots = shuffle(Array.from({ length: 10 }, (_, i) => ({ col: i % 5, row: Math.floor(i / 5) })));
    let n = 0;
    items.value = PLACES.flatMap((place) =>
        shuffle(place.items).slice(0, PER_PLACE).map((emoji) => {
            const spot = spots[n++];
            return {
                id: n,
                emoji,
                place: place.key,
                x: 4 + spot.col * 19 + Math.random() * 8,
                y: 34 + spot.row * 30 + Math.random() * 14,
                rot: Math.round(Math.random() * 60 - 30),
                done: false,
                missed: false,
                wiggle: false,
            };
        }),
    );
    selected.value = null;
    mistakes.value = 0;
    startedAt.value = null;
    seconds.value = 0;
    finished.value = false;
    clearInterval(clock);
};

newRound();
onBeforeUnmount(() => clearInterval(clock));

const left = computed(() => items.value.filter((i) => !i.done).length);
const placed = (key) => items.value.filter((i) => i.done && i.place === key);
const stars = computed(() => (mistakes.value === 0 ? 3 : mistakes.value <= 2 ? 2 : 1));

const startClock = () => {
    if (startedAt.value) return;
    startedAt.value = Date.now();
    clock = setInterval(() => (seconds.value = Math.floor((Date.now() - startedAt.value) / 1000)), 250);
};

const putAway = (item, placeKey) => {
    selected.value = null;
    const place = PLACES.find((p) => p.key === placeKey);

    if (item.place === placeKey) {
        item.done = true;
        say(place.phrase);
        if (left.value === 0) finish();
        return;
    }

    item.missed = true;
    mistakes.value++;
    item.wiggle = true;
    setTimeout(() => (item.wiggle = false), 500);
    say('Hmm, not there!');
};

const finish = () => {
    clearInterval(clock);
    finished.value = true;
    say('Wow! The classroom is sparkly clean!');
    router.post(
        route('classrooms.results.store', props.classroom.id),
        { game: 'tidy', score: items.value.filter((i) => !i.missed).length, total: items.value.length },
        { preserveState: true, preserveScroll: true },
    );
};

const tapPlace = (key) => {
    const item = items.value.find((i) => i.id === selected.value);
    if (item) putAway(item, key);
};

// Dragging (mouse and touch). A short press without moving counts as a tap.
const onPointerDown = (event, item) => {
    startClock();
    event.currentTarget.setPointerCapture(event.pointerId);
    drag.value = { id: item.id, startX: event.clientX, startY: event.clientY, dx: 0, dy: 0, moved: false };
};

const onPointerMove = (event) => {
    if (!drag.value) return;
    drag.value.dx = event.clientX - drag.value.startX;
    drag.value.dy = event.clientY - drag.value.startY;
    if (Math.hypot(drag.value.dx, drag.value.dy) > 8) drag.value.moved = true;
};

const onPointerUp = (event, item) => {
    const wasDrag = drag.value?.moved;
    drag.value = null;

    if (!wasDrag) {
        selected.value = selected.value === item.id ? null : item.id;
        return;
    }

    const target = document.elementsFromPoint(event.clientX, event.clientY).find((el) => el.dataset?.place);
    if (target) putAway(item, target.dataset.place);
};

const itemStyle = (item) => {
    const dragging = drag.value?.id === item.id;
    return {
        left: item.x + '%',
        top: item.y + '%',
        transform: dragging
            ? `translate(${drag.value.dx}px, ${drag.value.dy}px) scale(1.25)`
            : `rotate(${item.rot}deg)`,
        zIndex: dragging ? 30 : 10,
        transition: dragging ? 'none' : 'transform .2s',
    };
};
</script>

<template>
    <Head :title="`Messy Classroom - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Messy Classroom 🧸" :back="route('classrooms.show', classroom.id)">
                <span class="rounded-full bg-white px-4 py-2 text-xl font-extrabold shadow">⏱️ {{ seconds }}s</span>
                <span class="rounded-full bg-white px-4 py-2 text-xl font-extrabold shadow">🧺 {{ left }} left</span>
            </ClassHeader>
        </template>

        <p class="mb-4 text-xl font-bold text-stone-600">
            Oh no, what a mess! Drag each thing to where it belongs, or tap it and then tap the right place.
        </p>

        <ClassroomScene :classroom="classroom" :sparkly="finished" class="aspect-[16/10] w-full">
            <template v-for="item in items" :key="item.id">
                <button
                    v-if="!item.done"
                    type="button"
                    class="absolute flex h-16 w-16 touch-none items-center justify-center rounded-full text-5xl sm:h-20 sm:w-20 sm:text-6xl"
                    :class="[
                        selected === item.id ? 'bg-white/80 ring-4 ring-pink-500' : '',
                        item.wiggle ? 'animate-wiggle' : '',
                    ]"
                    :style="itemStyle(item)"
                    @pointerdown="onPointerDown($event, item)"
                    @pointermove="onPointerMove"
                    @pointerup="onPointerUp($event, item)"
                    @pointercancel="drag = null"
                >
                    {{ item.emoji }}
                </button>
            </template>

            <div v-if="finished" class="absolute inset-0 flex items-center justify-center text-9xl">
                <span class="animate-pop">✨</span>
            </div>
        </ClassroomScene>

        <div class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-5">
            <button
                v-for="place in PLACES"
                :key="place.key"
                type="button"
                :data-place="place.key"
                class="flex min-h-32 flex-col items-center rounded-3xl border-b-8 border-black/15 p-3 shadow-lg transition active:scale-95"
                :class="[place.bg, selected !== null ? 'ring-4 ring-white ring-offset-2 ring-offset-pink-300' : '']"
                @click="tapPlace(place.key)"
            >
                <span class="pointer-events-none text-5xl">{{ place.emoji }}</span>
                <span class="pointer-events-none text-xl font-extrabold leading-tight">{{ place.name }}</span>
                <span class="pointer-events-none mt-1 flex flex-wrap justify-center text-xl">
                    <span v-for="item in placed(place.key)" :key="item.id" class="animate-pop">{{ item.emoji }}</span>
                </span>
            </button>
        </div>

        <template v-if="finished">
            <Confetti />
            <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4">
                <div class="animate-pop rounded-3xl bg-white p-8 text-center shadow-2xl">
                    <p class="text-7xl">✨🧹✨</p>
                    <h2 class="mt-2 text-4xl font-extrabold">All tidy!</h2>
                    <p class="mt-2 text-5xl">
                        <span v-for="n in 3" :key="n" :class="n <= stars ? '' : 'opacity-20 grayscale'">⭐</span>
                    </p>
                    <p class="mt-2 text-2xl font-bold text-stone-600">
                        {{ seconds }} seconds, {{ mistakes }} {{ mistakes === 1 ? 'oops' : 'oopses' }}
                    </p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <BigButton colour="bg-purple-500 hover:bg-purple-600" @click="newRound">Make it messy again 🌪️</BigButton>
                        <BigButton :href="route('classrooms.show', classroom.id)">Back to class</BigButton>
                    </div>
                </div>
            </div>
        </template>
    </AuthenticatedLayout>
</template>
