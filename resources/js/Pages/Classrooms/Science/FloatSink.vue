<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import Confetti from '@/Components/Confetti.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({ classroom: Object, pupils: Array });

const THINGS = [
    { emoji: '🦆', name: 'rubber duck', floats: true, why: "It's full of air." },
    { emoji: '🍎', name: 'apple', floats: true, why: 'Apples have air inside them!' },
    { emoji: '🪵', name: 'piece of wood', floats: true, why: 'Wood is lighter than water.' },
    { emoji: '🍃', name: 'leaf', floats: true, why: 'Leaves are very light.' },
    { emoji: '🪶', name: 'feather', floats: true, why: 'Feathers are super light.' },
    { emoji: '🧽', name: 'sponge', floats: true, why: 'Sponges are full of air holes.' },
    { emoji: '🧊', name: 'ice cube', floats: true, why: 'Ice is lighter than water!' },
    { emoji: '🏐', name: 'ball', floats: true, why: "It's full of air." },
    { emoji: '🪨', name: 'rock', floats: false, why: 'Rocks are heavy.' },
    { emoji: '🔑', name: 'key', floats: false, why: 'Keys are made of heavy metal.' },
    { emoji: '🪙', name: 'coin', floats: false, why: 'Coins are made of metal.' },
    { emoji: '🥄', name: 'spoon', floats: false, why: 'Metal spoons sink.' },
    { emoji: '⚓', name: 'anchor', floats: false, why: 'Anchors are made to sink!' },
    { emoji: '🔩', name: 'bolt', floats: false, why: "It's a heavy bit of metal." },
    { emoji: '💍', name: 'ring', floats: false, why: 'Rings are made of metal.' },
    { emoji: '🥚', name: 'egg', floats: false, why: 'Eggs sink in tap water!' },
];

const PER_LESSON = 6;
const shuffle = (list) => [...list].sort(() => Math.random() - 0.5);

const things = ref([]);
const index = ref(0);
const phase = ref('guess'); // guess | dropping | result | finished
const guesses = ref({}); // pupilId -> true (floats) / false (sinks)
const scores = ref({});
const starred = ref(new Set());
let timers = [];

const later = (fn, ms) => timers.push(setTimeout(fn, ms));
onBeforeUnmount(() => timers.forEach(clearTimeout));

const thing = computed(() => things.value[index.value]);
const floaters = computed(() => props.pupils.filter((p) => guesses.value[p.id]));
const sinkers = computed(() => props.pupils.filter((p) => !guesses.value[p.id]));

const makeGuesses = () => {
    guesses.value = Object.fromEntries(props.pupils.map((p) => [p.id, Math.random() < 0.5]));
};

const newLesson = () => {
    // A mix of floaters and sinkers every time.
    const floats = shuffle(THINGS.filter((t) => t.floats)).slice(0, PER_LESSON / 2);
    const sinks = shuffle(THINGS.filter((t) => !t.floats)).slice(0, PER_LESSON / 2);
    things.value = shuffle([...floats, ...sinks]);
    index.value = 0;
    scores.value = Object.fromEntries(props.pupils.map((p) => [p.id, 0]));
    starred.value = new Set();
    phase.value = 'guess';
    makeGuesses();
    later(() => say(`What do you think? Will the ${things.value[0].name} float or sink?`), 300);
};

newLesson();

const drop = () => {
    phase.value = 'dropping';
    later(() => {
        phase.value = 'result';
        props.pupils.forEach((p) => {
            if (guesses.value[p.id] === thing.value.floats) scores.value[p.id]++;
        });
        say(`The ${thing.value.name} ${thing.value.floats ? 'floats' : 'sinks'}! ${thing.value.why}`);
    }, 1300);
};

const next = () => {
    if (index.value + 1 >= things.value.length) {
        phase.value = 'finished';
        const names = topScientists.value.map((p) => p.name).join(' and ');
        say(`Experiment finished! Top scientist: ${names}!`);
        return;
    }
    index.value++;
    phase.value = 'guess';
    makeGuesses();
    say(`Will the ${thing.value.name} float or sink?`);
};

const ranked = computed(() => [...props.pupils].sort((a, b) => scores.value[b.id] - scores.value[a.id]));
const topScore = computed(() => Math.max(0, ...Object.values(scores.value)));
const topScientists = computed(() => props.pupils.filter((p) => scores.value[p.id] === topScore.value && topScore.value > 0));

const giveStar = (pupil) => {
    router.post(route('pupils.stars.store', pupil.id), { reason: 'Super science' }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            starred.value = new Set([...starred.value, pupil.id]);
            say(`A gold star for ${pupil.name}!`);
        },
    });
};

// Where the object is in the tank (top, as a %).
const objectTop = computed(() => {
    if (phase.value === 'guess') return '2%';
    return thing.value.floats ? '24%' : '78%';
});
</script>

<template>
    <Head :title="`Float or Sink - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Float or Sink? 🦆" :back="route('classrooms.show', classroom.id)">
                <span v-if="phase !== 'finished'" class="rounded-full bg-white px-4 py-2 text-xl font-extrabold shadow">
                    🧪 {{ index + 1 }} of {{ things.length }}
                </span>
            </ClassHeader>
        </template>

        <div v-if="!pupils.length" class="rounded-3xl bg-white p-8 text-center text-2xl font-bold shadow">
            Your class needs pupils to do experiments!
            <Link :href="route('classrooms.edit', classroom.id)" class="text-pink-600 underline">Add some names</Link>.
        </div>

        <div v-else-if="phase !== 'finished'" class="grid items-start gap-6 lg:grid-cols-[1fr_22rem_1fr]">
            <!-- Floats column -->
            <section
                class="order-2 rounded-3xl p-4 shadow-lg transition lg:order-1"
                :class="phase === 'result' ? (thing.floats ? 'bg-emerald-100 ring-4 ring-emerald-400' : 'bg-stone-100 opacity-60') : 'bg-white'"
            >
                <h2 class="text-center text-2xl font-extrabold">🛟 Floats</h2>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    <span v-for="pupil in floaters" :key="pupil.id" class="rounded-full bg-sky-100 px-3 py-1 text-lg font-bold">
                        <span v-if="phase === 'result' && thing.floats">✓ </span>{{ pupil.name }}
                    </span>
                    <span v-if="!floaters.length" class="font-hand text-xl text-stone-400">Nobody</span>
                </div>
            </section>

            <!-- The tank -->
            <div class="order-1 flex flex-col items-center lg:order-2">
                <p class="mb-2 text-center text-3xl font-extrabold">
                    The {{ thing.name }} {{ thing.emoji }}
                </p>
                <div class="relative h-96 w-full max-w-sm overflow-hidden rounded-b-3xl rounded-t-lg border-x-8 border-b-8 border-sky-200 bg-sky-50 shadow-xl">
                    <!-- water -->
                    <div class="absolute inset-x-0 bottom-0 top-[30%] bg-gradient-to-b from-sky-300/70 to-sky-500/80">
                        <div class="absolute -top-2 inset-x-0 h-4 rounded-full bg-sky-200/80" />
                    </div>
                    <span
                        :key="index"
                        class="absolute left-1/2 -translate-x-1/2 text-7xl"
                        :class="[
                            phase === 'guess' ? 'animate-float' : '',
                            phase === 'result' && thing.floats ? 'animate-float' : '',
                        ]"
                        :style="{
                            top: objectTop,
                            transition: phase === 'guess' ? 'none' : `top ${thing.floats ? 0.7 : 1.2}s cubic-bezier(.5,0,.75,1)`,
                        }"
                    >
                        {{ thing.emoji }}
                    </span>
                    <span v-if="phase !== 'guess'" class="absolute left-1/2 top-[18%] -translate-x-1/2 animate-pop text-6xl [animation-delay:.4s] opacity-0 [animation-fill-mode:forwards]">💦</span>
                    <span v-if="phase === 'result' && !thing.floats" class="absolute bottom-[25%] left-[60%] animate-float text-2xl">🫧</span>
                </div>

                <p v-if="phase === 'result'" class="mt-3 animate-pop text-center text-4xl font-extrabold" :class="thing.floats ? 'text-sky-600' : 'text-indigo-700'">
                    It {{ thing.floats ? 'floats! 🛟' : 'sinks! ⚓' }}
                </p>
                <p v-if="phase === 'result'" class="text-center font-hand text-2xl text-stone-600">{{ thing.why }}</p>

                <div class="mt-4">
                    <BigButton v-if="phase === 'guess'" colour="bg-sky-500 hover:bg-sky-600" @click="drop">Drop it in! 💦</BigButton>
                    <BigButton v-else-if="phase === 'result'" colour="bg-emerald-500 hover:bg-emerald-600" @click="next">
                        {{ index + 1 < things.length ? 'Next experiment ➡️' : 'See the results 🏆' }}
                    </BigButton>
                </div>
            </div>

            <!-- Sinks column -->
            <section
                class="order-3 rounded-3xl p-4 shadow-lg transition"
                :class="phase === 'result' ? (!thing.floats ? 'bg-emerald-100 ring-4 ring-emerald-400' : 'bg-stone-100 opacity-60') : 'bg-white'"
            >
                <h2 class="text-center text-2xl font-extrabold">⚓ Sinks</h2>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    <span v-for="pupil in sinkers" :key="pupil.id" class="rounded-full bg-indigo-100 px-3 py-1 text-lg font-bold">
                        <span v-if="phase === 'result' && !thing.floats">✓ </span>{{ pupil.name }}
                    </span>
                    <span v-if="!sinkers.length" class="font-hand text-xl text-stone-400">Nobody</span>
                </div>
            </section>
        </div>

        <!-- Results -->
        <div v-else class="mx-auto max-w-2xl">
            <Confetti />
            <div class="animate-pop rounded-3xl bg-white p-6 text-center shadow-2xl sm:p-8">
                <p class="text-7xl">🔬</p>
                <h2 class="text-4xl font-extrabold">Experiment results</h2>
                <p v-if="topScientists.length" class="mt-2 text-2xl font-bold text-amber-600">
                    👑 Top scientist: {{ topScientists.map((p) => p.name).join(' & ') }}
                </p>

                <div class="mt-4 flex flex-wrap justify-center gap-3">
                    <BigButton
                        v-for="pupil in topScientists"
                        :key="pupil.id"
                        colour="bg-amber-400 hover:bg-amber-500"
                        :disabled="starred.has(pupil.id)"
                        @click="giveStar(pupil)"
                    >
                        {{ starred.has(pupil.id) ? `⭐ Given to ${pupil.name}` : `Give ${pupil.name} a gold star ⭐` }}
                    </BigButton>
                </div>

                <ol class="lined-paper mt-6 rounded-2xl p-4 pl-16 text-left font-hand text-2xl leading-[48px]">
                    <li v-for="pupil in ranked" :key="pupil.id" class="flex justify-between">
                        <span>{{ pupil.name }} <span v-if="topScientists.includes(pupil)">👑</span></span>
                        <span>{{ scores[pupil.id] }} / {{ things.length }}</span>
                    </li>
                </ol>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <BigButton colour="bg-sky-500 hover:bg-sky-600" @click="newLesson">New experiment 🧪</BigButton>
                    <BigButton :href="route('classrooms.show', classroom.id)">Back to class</BigButton>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
