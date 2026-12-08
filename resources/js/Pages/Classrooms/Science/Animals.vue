<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import Confetti from '@/Components/Confetti.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { useDragToPlace } from '@/lib/useDragToPlace';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps({ classroom: Object });

const HOMES = [
    {
        key: 'sea', emoji: '🌊', name: 'Sea', where: 'in the sea', bg: 'bg-gradient-to-b from-sky-300 to-blue-500',
        animals: [
            ['🐙', 'octopus', 'Octopuses have eight arms and live in the sea.'],
            ['🐠', 'fish', 'Blub blub! Fish live in the sea.'],
            ['🐳', 'whale', 'Whales are the biggest animals in the sea!'],
            ['🦈', 'shark', 'Sharks swim in the sea.'],
            ['🦀', 'crab', 'Snip snap! Crabs live by the sea.'],
            ['🐬', 'dolphin', 'Eee eee! Dolphins live in the sea.'],
        ],
    },
    {
        key: 'farm', emoji: '🚜', name: 'Farm', where: 'on a farm', bg: 'bg-gradient-to-b from-sky-200 via-lime-200 to-lime-400',
        animals: [
            ['🐄', 'cow', 'Moo! Cows live on the farm.'],
            ['🐖', 'pig', 'Oink oink! Pigs live on the farm.'],
            ['🐑', 'sheep', 'Baa! Sheep live on the farm.'],
            ['🐓', 'rooster', 'Cock-a-doodle-doo! Roosters live on the farm.'],
            ['🐴', 'horse', 'Neigh! Horses live on the farm.'],
        ],
    },
    {
        key: 'jungle', emoji: '🌴', name: 'Jungle', where: 'in the jungle', bg: 'bg-gradient-to-b from-emerald-300 to-green-700',
        animals: [
            ['🐒', 'monkey', 'Ooh ooh, ah ah! Monkeys live in the jungle.'],
            ['🦜', 'parrot', 'Squawk! Parrots live in the jungle.'],
            ['🐯', 'tiger', 'Roar! Tigers live in the jungle.'],
            ['🐍', 'snake', 'Hiss! Snakes live in the jungle.'],
            ['🦍', 'gorilla', 'Gorillas live in the jungle.'],
            ['🦥', 'sloth', 'Sloths hang slowly from the jungle trees.'],
        ],
    },
    {
        key: 'snow', emoji: '❄️', name: 'Snowy places', where: 'in the snow', bg: 'bg-gradient-to-b from-slate-100 to-sky-200',
        animals: [
            ['🐧', 'penguin', "Penguins live where it's icy and cold!"],
            ['🐻‍❄️', 'polar bear', 'Polar bears live in snowy places.'],
            ['🦌', 'reindeer', "Reindeer live where it's snowy."],
        ],
    },
];

const PER_HOME = 2;
const shuffle = (list) => [...list].sort(() => Math.random() - 0.5);

const animals = ref([]);
const mistakes = ref(0);
const wiggling = ref(null);
const finished = ref(false);

const newRound = () => {
    let id = 0;
    animals.value = shuffle(
        HOMES.flatMap((home) =>
            shuffle(home.animals).slice(0, PER_HOME).map(([emoji, name, line]) => ({ id: ++id, emoji, name, line, home: home.key, done: false })),
        ),
    );
    mistakes.value = 0;
    finished.value = false;
    say('Can you help the animals find their homes?');
};

const { selected, listeners, tapPlace, dragStyle } = useDragToPlace({
    onPlace: (id, homeKey) => {
        const animal = animals.value.find((a) => a.id === id);
        const home = HOMES.find((h) => h.key === homeKey);

        if (animal.home === homeKey) {
            animal.done = true;
            say(animal.line);
            if (animals.value.every((a) => a.done)) {
                setTimeout(() => {
                    finished.value = true;
                    say('Every animal is home! Brilliant!');
                }, 2500);
            }
            return;
        }

        mistakes.value++;
        wiggling.value = id;
        setTimeout(() => (wiggling.value = null), 500);
        say(`Hmm, does a ${animal.name} live ${home.where}?`);
    },
});

newRound();

const waiting = computed(() => animals.value.filter((a) => !a.done));
const homeAnimals = (key) => animals.value.filter((a) => a.done && a.home === key);
const stars = computed(() => (mistakes.value === 0 ? 3 : mistakes.value <= 2 ? 2 : 1));
</script>

<template>
    <Head :title="`Animal Homes - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Animal Homes 🐧" :back="route('classrooms.show', classroom.id)" />
        </template>

        <p class="mb-4 text-xl font-bold text-stone-600">
            Drag each animal to where it lives, or tap an animal and then tap its home.
        </p>

        <!-- The zoo bus -->
        <div class="mb-6 rounded-3xl border-b-8 border-amber-600 bg-amber-300 p-4 shadow-lg">
            <p class="mb-2 text-xl font-extrabold">🚌 Waiting on the bus</p>
            <div class="flex min-h-20 flex-wrap gap-3">
                <button
                    v-for="animal in waiting"
                    :key="animal.id"
                    type="button"
                    class="relative flex h-20 w-20 touch-none items-center justify-center rounded-2xl bg-white text-5xl shadow"
                    :class="[
                        selected === animal.id ? 'scale-110 ring-4 ring-pink-500' : '',
                        wiggling === animal.id ? 'animate-wiggle' : '',
                    ]"
                    :style="dragStyle(animal.id)"
                    v-on="listeners(animal.id)"
                >
                    {{ animal.emoji }}
                </button>
                <span v-if="!waiting.length" class="self-center font-hand text-2xl">Everyone's off the bus! 🎉</span>
            </div>
        </div>

        <!-- Homes -->
        <div class="grid grid-cols-2 gap-4">
            <button
                v-for="home in HOMES"
                :key="home.key"
                type="button"
                :data-place="home.key"
                class="flex min-h-44 flex-col items-center rounded-3xl p-4 text-left shadow-lg transition active:scale-[.98]"
                :class="[home.bg, selected !== null ? 'ring-4 ring-pink-300' : '']"
                @click="tapPlace(home.key)"
            >
                <span class="pointer-events-none text-5xl">{{ home.emoji }}</span>
                <span class="pointer-events-none rounded-full bg-white/80 px-3 text-2xl font-extrabold">{{ home.name }}</span>
                <span class="pointer-events-none mt-2 flex flex-wrap justify-center gap-1 text-5xl">
                    <span v-for="animal in homeAnimals(home.key)" :key="animal.id" class="animate-pop">{{ animal.emoji }}</span>
                </span>
            </button>
        </div>

        <template v-if="finished">
            <Confetti />
            <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4">
                <div class="animate-pop rounded-3xl bg-white p-8 text-center shadow-2xl">
                    <p class="text-7xl">🐧🐄🐒🐙</p>
                    <h2 class="mt-2 text-4xl font-extrabold">Everyone's home!</h2>
                    <p class="mt-2 text-5xl">
                        <span v-for="n in 3" :key="n" :class="n <= stars ? '' : 'opacity-20 grayscale'">⭐</span>
                    </p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <BigButton colour="bg-orange-500 hover:bg-orange-600" @click="newRound">Play again 🔁</BigButton>
                        <BigButton :href="route('classrooms.show', classroom.id)">Back to class</BigButton>
                    </div>
                </div>
            </div>
        </template>
    </AuthenticatedLayout>
</template>
