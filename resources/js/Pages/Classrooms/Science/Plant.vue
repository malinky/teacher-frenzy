<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import Confetti from '@/Components/Confetti.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { useDragToPlace } from '@/lib/useDragToPlace';
import { Head } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

defineProps({ classroom: Object });

const FLOWERS = ['🌻', '🌷', '🌹', '🌼', '🌺'];
const STEM_HEIGHTS = [0, 40, 100, 160, 190]; // px, for each stage
const STAGE_LINES = ['', 'Look, a little sprout!', 'Some leaves are growing!', "There's a bud!", 'Wow, a beautiful flower!'];

// Labelling quiz. Spots are positioned around the grown plant (in px, inside a 320 x 416 box).
const PARTS = [
    { key: 'flower', label: 'Flower', fact: 'Flowers make seeds, and bees love them!', spot: { left: 210, top: 40 }, arrow: '⬅️' },
    { key: 'leaf', label: 'Leaf', fact: 'Leaves use sunshine to make food for the plant!', spot: { left: 220, top: 170 }, arrow: '⬅️' },
    { key: 'stem', label: 'Stem', fact: 'The stem carries water up to the leaves!', spot: { left: 4, top: 215 }, arrow: '➡️' },
    { key: 'roots', label: 'Roots', fact: 'The roots drink water from the soil!', spot: { left: 4, top: 320 }, arrow: '➡️' },
];

const flower = ref(FLOWERS[0]);
const stage = ref(0);
const hadWater = ref(false);
const hadSun = ref(false);
const last = ref(null);
const drooping = ref(false);
const effect = ref(null); // 'water' | 'sun'
const phase = ref('grow'); // grow | label | done
const placed = ref(new Set());
const wiggling = ref(null);
const timers = [];

const later = (fn, ms) => timers.push(setTimeout(fn, ms));
onBeforeUnmount(() => timers.forEach(clearTimeout));

const stemHeight = computed(() => STEM_HEIGHTS[stage.value]);

const plantSeed = () => {
    flower.value = FLOWERS[Math.floor(Math.random() * FLOWERS.length)];
    stage.value = 0;
    hadWater.value = false;
    hadSun.value = false;
    last.value = null;
    drooping.value = false;
    phase.value = 'grow';
    placed.value = new Set();
    say('Here is a seed. Give it water and sunshine to help it grow!');
};

plantSeed();

const care = (what) => {
    if (phase.value !== 'grow' || effect.value) return;

    effect.value = what;
    later(() => (effect.value = null), 1200);

    if (last.value === what) {
        drooping.value = true;
        say(what === 'water' ? 'Too much water! Try some sunshine.' : 'Too much sun! It needs a drink of water.');
        return;
    }

    last.value = what;
    drooping.value = false;
    if (what === 'water') hadWater.value = true;
    else hadSun.value = true;

    if (hadWater.value && hadSun.value) {
        later(() => {
            stage.value++;
            hadWater.value = false;
            hadSun.value = false;
            last.value = null;
            say(STAGE_LINES[stage.value]);
            if (stage.value === STEM_HEIGHTS.length - 1) {
                later(() => {
                    phase.value = 'label';
                    say('Can you label the parts of your plant?');
                }, 2200);
            }
        }, 700);
    } else {
        say(what === 'water' ? 'Slurp! Now some sunshine?' : 'Lovely and warm! Now a drink of water?');
    }
};

const { selected, listeners, tapPlace, dragStyle } = useDragToPlace({
    onPlace: (partKey, spotKey) => {
        const part = PARTS.find((p) => p.key === partKey);
        if (partKey === spotKey) {
            placed.value = new Set([...placed.value, partKey]);
            say(`${part.label}! ${part.fact}`);
            if (placed.value.size === PARTS.length) {
                later(() => {
                    phase.value = 'done';
                    say('You know all the parts of a plant! Super scientist!');
                }, 2500);
            }
        } else {
            wiggling.value = partKey;
            later(() => (wiggling.value = null), 500);
            say('Not quite! Try another spot.');
        }
    },
});
</script>

<template>
    <Head :title="`Grow a Plant - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Grow a Plant 🌱" :back="route('classrooms.show', classroom.id)" />
        </template>

        <p class="mb-4 text-center text-xl font-bold text-stone-600">
            <template v-if="phase === 'grow'">Plants need water 💧 <b>and</b> sunshine ☀️ to grow. Not too much of one!</template>
            <template v-else>Drag each label to the right part of the plant, or tap a label then tap a spot.</template>
        </p>

        <div class="flex flex-col items-center gap-6 md:flex-row md:items-start md:justify-center">
            <!-- The plant -->
            <div class="relative h-[26rem] w-80 shrink-0 overflow-hidden rounded-3xl bg-gradient-to-b from-sky-200 to-sky-50 shadow-xl">
                <!-- Weather -->
                <span class="absolute right-3 top-3 text-6xl transition" :class="effect === 'sun' ? 'scale-125 animate-pulse' : 'opacity-40'">☀️</span>
                <template v-if="effect === 'water'">
                    <span class="absolute left-6 top-3 animate-pop text-6xl">🌧️</span>
                    <span
                        v-for="n in 6"
                        :key="n"
                        class="drop absolute text-2xl"
                        :style="{ left: 70 + n * 25 + 'px', animationDelay: n * 0.1 + 's' }"
                    >💧</span>
                </template>

                <!-- Ground and roots -->
                <div class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-b from-amber-700 to-amber-900" />
                <template v-if="stage >= 1">
                    <div
                        v-for="(angle, i) in [-35, -10, 15, 40]"
                        :key="i"
                        class="absolute left-1/2 w-1 origin-top rounded-full bg-amber-200 transition-all duration-700"
                        :style="{ top: '304px', height: 20 + stage * 12 + 'px', rotate: angle + 'deg' }"
                    />
                </template>
                <span v-else class="absolute left-1/2 top-[290px] -translate-x-1/2 text-4xl">🌰</span>

                <!-- Stem, leaves and flower, growing up from the ground -->
                <div
                    class="absolute bottom-28 left-1/2 origin-bottom transition-transform duration-500"
                    :style="{ rotate: drooping ? '-18deg' : '0deg' }"
                >
                    <div
                        class="absolute bottom-0 w-3 -translate-x-1/2 rounded-t-full bg-green-600 transition-all duration-700"
                        :style="{ height: stemHeight + 'px' }"
                    />
                    <span
                        v-if="stage === 1"
                        class="absolute -translate-x-1/2 animate-pop text-5xl"
                        :style="{ bottom: stemHeight - 10 + 'px' }"
                    >🌱</span>
                    <template v-if="stage >= 2">
                        <span class="absolute right-0 animate-pop text-5xl" :style="{ bottom: stemHeight * 0.4 + 'px' }">🍃</span>
                        <span class="absolute left-0 -scale-x-100 animate-pop text-5xl" :style="{ bottom: stemHeight * 0.55 + 'px' }">🍃</span>
                    </template>
                    <span
                        v-if="stage === 3"
                        class="absolute h-8 w-6 -translate-x-1/2 animate-pop rounded-full bg-green-400 ring-4 ring-green-600"
                        :style="{ bottom: stemHeight - 6 + 'px' }"
                    />
                    <span
                        v-if="stage === 4"
                        class="absolute -translate-x-1/2 animate-pop text-7xl"
                        :style="{ bottom: stemHeight - 16 + 'px' }"
                    >{{ flower }}</span>
                </div>

                <!-- Label spots -->
                <template v-if="phase !== 'grow'">
                    <div
                        v-for="part in PARTS"
                        :key="part.key"
                        :data-place="part.key"
                        class="absolute flex h-12 items-center gap-1 rounded-full px-2 text-lg font-extrabold shadow"
                        :class="placed.has(part.key) ? 'bg-emerald-500 text-white' : 'border-4 border-dashed border-pink-400 bg-white/90'"
                        :style="{ left: part.spot.left + 'px', top: part.spot.top + 'px' }"
                        @click="tapPlace(part.key)"
                    >
                        <template v-if="part.arrow === '➡️'">
                            <span class="pointer-events-none">{{ placed.has(part.key) ? part.label : '❓' }}</span>
                            <span class="pointer-events-none">{{ part.arrow }}</span>
                        </template>
                        <template v-else>
                            <span class="pointer-events-none">{{ part.arrow }}</span>
                            <span class="pointer-events-none">{{ placed.has(part.key) ? part.label : '❓' }}</span>
                        </template>
                    </div>
                </template>
            </div>

            <!-- Controls -->
            <div class="flex flex-col items-center gap-4">
                <template v-if="phase === 'grow'">
                    <div class="flex gap-4 md:flex-col">
                        <button
                            type="button"
                            class="flex h-32 w-32 flex-col items-center justify-center rounded-3xl border-b-8 border-sky-700 bg-sky-400 text-white shadow-lg transition active:scale-95"
                            @click="care('water')"
                        >
                            <span class="text-6xl">💧</span>
                            <span class="text-2xl font-extrabold">Water</span>
                        </button>
                        <button
                            type="button"
                            class="flex h-32 w-32 flex-col items-center justify-center rounded-3xl border-b-8 border-amber-600 bg-amber-300 shadow-lg transition active:scale-95"
                            @click="care('sun')"
                        >
                            <span class="text-6xl">☀️</span>
                            <span class="text-2xl font-extrabold">Sunshine</span>
                        </button>
                    </div>
                    <div class="flex gap-2 text-3xl" title="How much it has grown">
                        <span v-for="n in 4" :key="n" :class="n <= stage ? '' : 'opacity-20 grayscale'">🌱</span>
                    </div>
                </template>

                <template v-else>
                    <div class="grid grid-cols-2 gap-3">
                        <template v-for="part in PARTS" :key="part.key">
                            <button
                                v-if="!placed.has(part.key)"
                                type="button"
                                class="relative touch-none rounded-2xl border-b-4 border-pink-700 px-5 py-3 text-2xl font-extrabold text-white shadow-lg"
                                :class="[selected === part.key ? 'scale-110 bg-pink-600 ring-4 ring-pink-300' : 'bg-pink-500', wiggling === part.key ? 'animate-wiggle' : '']"
                                :style="dragStyle(part.key)"
                                v-on="listeners(part.key)"
                            >
                                {{ part.label }}
                            </button>
                        </template>
                    </div>
                    <BigButton v-if="phase === 'done'" colour="bg-lime-500 hover:bg-lime-600" @click="plantSeed">Grow another 🌰</BigButton>
                </template>
            </div>
        </div>

        <Confetti v-if="phase === 'done'" />
    </AuthenticatedLayout>
</template>

<style scoped>
.drop {
    top: 60px;
    opacity: 0;
    animation: fall 0.9s ease-in forwards;
}

@keyframes fall {
    0% { transform: translateY(0); opacity: 1; }
    100% { transform: translateY(200px); opacity: 0; }
}
</style>
