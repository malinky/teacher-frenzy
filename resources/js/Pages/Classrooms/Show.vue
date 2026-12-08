<script setup>
import ClassHeader from '@/Components/ClassHeader.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { colourFor } from '@/lib/colours';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    classroom: Object,
    pupils: Array,
    registerToday: Object,
    starCount: Number,
    results: Array,
});

const colour = computed(() => colourFor(props.classroom.colour));

const games = computed(() => [
    {
        route: 'classrooms.register',
        emoji: '📋',
        title: 'Take the Register',
        note: props.registerToday ? `Done today: ${props.registerToday.here} here` : 'Who is here today?',
        bg: 'bg-sky-400',
    },
    { route: 'classrooms.spelling', emoji: '✏️', title: 'Mark Spelling', note: 'Tick or cross the words', bg: 'bg-pink-400' },
    { route: 'classrooms.maths', emoji: '➕', title: 'Mark Maths', note: 'Are the sums right?', bg: 'bg-purple-400' },
    { route: 'classrooms.stars', emoji: '⭐', title: 'Gold Stars', note: `${props.starCount} stars given`, bg: 'bg-amber-400' },
    { route: 'classrooms.seating', emoji: '🪑', title: 'Seating Plan', note: 'Who sits where?', bg: 'bg-emerald-400' },
]);

const tidyGames = [
    { route: 'classrooms.tidy', emoji: '🧸', title: 'Messy Classroom', note: 'Put everything away', bg: 'bg-pink-300' },
    { route: 'classrooms.whiteboard', emoji: '🧽', title: 'Wipe the Board', note: 'Find the secret message', bg: 'bg-sky-300' },
    { route: 'classrooms.jobs', emoji: '🌱', title: 'Classroom Jobs', note: 'Who does what today?', bg: 'bg-emerald-300' },
    { route: 'classrooms.litter', emoji: '🗑️', title: 'Pick Up Litter', note: 'Quick, before it vanishes!', bg: 'bg-amber-300' },
];

const scienceGames = [
    { route: 'classrooms.science.float-sink', emoji: '🦆', title: 'Float or Sink', note: 'Drop it in and see!', bg: 'bg-cyan-300' },
    { route: 'classrooms.science.colours', emoji: '🧪', title: 'Colour Lab', note: 'Mix paints to make new colours', bg: 'bg-fuchsia-300' },
    { route: 'classrooms.science.plant', emoji: '🌻', title: 'Grow a Plant', note: 'Water and sunshine', bg: 'bg-lime-300' },
    { route: 'classrooms.science.animals', emoji: '🐧', title: 'Animal Homes', note: 'Where do they live?', bg: 'bg-orange-300' },
];

const gameName = { spelling: '✏️ Spelling', maths: '➕ Maths', tidy: '🧸 Messy classroom', litter: '🗑️ Litter' };
</script>

<template>
    <Head :title="classroom.name" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Classroom" :back="route('dashboard')">
                <Link
                    :href="route('classrooms.edit', classroom.id)"
                    class="rounded-full bg-white px-4 py-2 font-bold shadow ring-2 ring-stone-200 hover:bg-stone-50"
                >
                    ✏️ Change class
                </Link>
            </ClassHeader>
        </template>

        <div
            v-if="!pupils.length"
            class="mb-6 rounded-3xl bg-amber-100 p-6 text-center text-2xl font-bold ring-4 ring-amber-300"
        >
            Your class has no pupils yet!
            <Link :href="route('classrooms.edit', classroom.id)" class="text-pink-600 underline">Add some names</Link>
            to start playing.
        </div>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
            <Link
                v-for="(game, i) in games"
                :key="game.route"
                :href="route(game.route, classroom.id)"
                class="group flex animate-rise flex-col items-center rounded-3xl bg-white p-4 text-center shadow-lg transition hover:-translate-y-1 hover:shadow-xl"
                :style="{ animationDelay: i * 70 + 'ms' }"
            >
                <span
                    class="flex h-24 w-24 items-center justify-center rounded-full text-6xl shadow-inner group-hover:animate-wiggle"
                    :class="game.bg"
                >
                    {{ game.emoji }}
                </span>
                <span class="mt-3 text-2xl font-extrabold leading-tight">{{ game.title }}</span>
                <span class="text-stone-500">{{ game.note }}</span>
            </Link>
        </div>

        <h2 class="mb-3 mt-10 text-3xl font-extrabold">🧹 Tidy Up Time</h2>
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <Link
                v-for="(game, i) in tidyGames"
                :key="game.route"
                :href="route(game.route, classroom.id)"
                class="group flex animate-rise flex-col items-center rounded-3xl bg-white p-4 text-center shadow-lg transition hover:-translate-y-1 hover:shadow-xl"
                :style="{ animationDelay: (i + 5) * 70 + 'ms' }"
            >
                <span
                    class="flex h-24 w-24 items-center justify-center rounded-full text-6xl shadow-inner group-hover:animate-wiggle"
                    :class="game.bg"
                >
                    {{ game.emoji }}
                </span>
                <span class="mt-3 text-2xl font-extrabold leading-tight">{{ game.title }}</span>
                <span class="text-stone-500">{{ game.note }}</span>
            </Link>
        </div>

        <h2 class="mb-3 mt-10 text-3xl font-extrabold">🔬 Science Lab</h2>
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <Link
                v-for="(game, i) in scienceGames"
                :key="game.route"
                :href="route(game.route, classroom.id)"
                class="group flex animate-rise flex-col items-center rounded-3xl bg-white p-4 text-center shadow-lg transition hover:-translate-y-1 hover:shadow-xl"
                :style="{ animationDelay: (i + 9) * 70 + 'ms' }"
            >
                <span
                    class="flex h-24 w-24 items-center justify-center rounded-full text-6xl shadow-inner group-hover:animate-wiggle"
                    :class="game.bg"
                >
                    {{ game.emoji }}
                </span>
                <span class="mt-3 text-2xl font-extrabold leading-tight">{{ game.title }}</span>
                <span class="text-stone-500">{{ game.note }}</span>
            </Link>
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-2">
            <section class="rounded-3xl p-6 shadow-lg" :class="colour.soft">
                <h2 class="text-2xl font-extrabold">Our class ({{ pupils.length }})</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span
                        v-for="pupil in pupils"
                        :key="pupil.id"
                        class="rounded-full bg-white px-4 py-1 text-xl font-bold shadow-sm"
                    >
                        {{ pupil.name }}
                    </span>
                </div>
            </section>

            <section class="lined-paper rounded-3xl p-6 pl-16 shadow-lg">
                <h2 class="text-2xl font-extrabold">Marking scores</h2>
                <ul v-if="results.length" class="mt-2 font-hand text-2xl leading-[48px]">
                    <li v-for="result in results" :key="result.id">
                        {{ gameName[result.game] }}: {{ result.score }} / {{ result.total }}
                        <span v-if="result.score === result.total">🌟</span>
                    </li>
                </ul>
                <p v-else class="mt-2 font-hand text-2xl text-stone-400">No marking done yet.</p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
