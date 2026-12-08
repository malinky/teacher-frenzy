<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import Confetti from '@/Components/Confetti.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { Head } from '@inertiajs/vue3';
import { nextTick, onMounted, ref } from 'vue';

const props = defineProps({ classroom: Object });

const MESSAGES = [
    { emoji: '⭐', text: `Well done ${props.classroom.name}!` },
    { emoji: '🏠', text: 'Home time!' },
    { emoji: '🍦', text: 'Ice cream for lunch!' },
    { emoji: '🌟', text: 'Gold stars for everyone!' },
    { emoji: '🎉', text: 'Party on Friday!' },
    { emoji: '🐶', text: 'Bring your pet to school day!' },
    { emoji: '⚽', text: 'Extra playtime!' },
    { emoji: '📚', text: 'Story time next!' },
    { emoji: '🌈', text: 'You are the best teacher!' },
    { emoji: '🎨', text: 'Painting this afternoon!' },
];

const MARKERS = ['#e11d48', '#2563eb', '#16a34a', '#111827', '#9333ea', '#ea580c'];
const BOARD = '#fbfbfa';
const CLEAN_ENOUGH = 0.85;

const canvas = ref(null);
const message = ref(MESSAGES[0]);
const cleared = ref(0);
const done = ref(false);
const sponge = ref(null); // { x, y } while rubbing

let ctx;
let last = null;
let strokes = 0;

const rand = (min, max) => min + Math.random() * (max - min);

const scribble = () => {
    const el = canvas.value;
    const ratio = window.devicePixelRatio || 1;
    el.width = el.clientWidth * ratio;
    el.height = el.clientHeight * ratio;
    ctx = el.getContext('2d');

    const { width: w, height: h } = el;
    ctx.globalCompositeOperation = 'source-over';
    ctx.fillStyle = BOARD;
    ctx.fillRect(0, 0, w, h);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    // Wiggly marker lines
    for (let i = 0; i < 28; i++) {
        ctx.strokeStyle = MARKERS[i % MARKERS.length];
        ctx.lineWidth = rand(4, 10) * ratio;
        ctx.beginPath();
        ctx.moveTo(rand(0, w), rand(0, h));
        ctx.bezierCurveTo(rand(0, w), rand(0, h), rand(0, w), rand(0, h), rand(0, w), rand(0, h));
        ctx.stroke();
    }

    // Doodles: circles, smiley faces and zig-zags
    for (let i = 0; i < 8; i++) {
        ctx.strokeStyle = MARKERS[(i + 2) % MARKERS.length];
        ctx.lineWidth = 6 * ratio;
        const x = rand(0.1, 0.9) * w, y = rand(0.15, 0.85) * h, r = rand(25, 55) * ratio;
        ctx.beginPath();
        ctx.arc(x, y, r, 0, Math.PI * 2);
        ctx.stroke();
        if (i % 2 === 0) {
            ctx.beginPath();
            ctx.arc(x, y + r * 0.1, r * 0.55, 0.15 * Math.PI, 0.85 * Math.PI);
            ctx.stroke();
            ctx.fillStyle = ctx.strokeStyle;
            ctx.fillRect(x - r * 0.35, y - r * 0.35, 6 * ratio, 6 * ratio);
            ctx.fillRect(x + r * 0.25, y - r * 0.35, 6 * ratio, 6 * ratio);
        }
    }

    // Letters and sums, like children have been writing on it
    const words = ['ABC', '2+2', 'cat', 'hello', '123', 'zzz', 'xoxo', 'mum', '5+1'];
    for (let i = 0; i < 14; i++) {
        ctx.fillStyle = MARKERS[i % MARKERS.length];
        ctx.font = `${Math.round(rand(30, 60) * ratio)}px "Patrick Hand", cursive`;
        ctx.save();
        ctx.translate(rand(0, w * 0.85), rand(h * 0.1, h));
        ctx.rotate(rand(-0.4, 0.4));
        ctx.fillText(words[i % words.length], 0, 0);
        ctx.restore();
    }

    // A thick scribble right across the middle so the message is well hidden
    for (let i = 0; i < 4; i++) {
        ctx.strokeStyle = MARKERS[(i + 4) % MARKERS.length];
        ctx.lineWidth = 14 * ratio;
        ctx.beginPath();
        ctx.moveTo(w * 0.08, h * (0.35 + i * 0.1));
        for (let x = w * 0.08; x < w * 0.92; x += 40 * ratio) {
            ctx.lineTo(x, h * (0.35 + i * 0.1) + rand(-30, 30) * ratio);
        }
        ctx.stroke();
    }
};

const newBoard = async () => {
    const others = MESSAGES.filter((m) => m !== message.value);
    message.value = others[Math.floor(Math.random() * others.length)];
    done.value = false;
    cleared.value = 0;
    await nextTick();
    scribble();
};

onMounted(newBoard);

const point = (event) => {
    const rect = canvas.value.getBoundingClientRect();
    const ratio = canvas.value.width / rect.width;
    return {
        x: (event.clientX - rect.left) * ratio,
        y: (event.clientY - rect.top) * ratio,
        px: event.clientX - rect.left,
        py: event.clientY - rect.top,
    };
};

const rub = (from, to) => {
    const ratio = canvas.value.width / canvas.value.getBoundingClientRect().width;
    ctx.globalCompositeOperation = 'destination-out';
    ctx.lineWidth = 80 * ratio;
    ctx.beginPath();
    ctx.moveTo(from.x, from.y);
    ctx.lineTo(to.x, to.y);
    ctx.stroke();
};

const measure = () => {
    const { width, height } = canvas.value;
    const data = ctx.getImageData(0, 0, width, height).data;
    let clear = 0, total = 0;
    for (let i = 3; i < data.length; i += 4 * 37) {
        total++;
        if (data[i] === 0) clear++;
    }
    cleared.value = clear / total;

    if (cleared.value >= CLEAN_ENOUGH && !done.value) {
        done.value = true;
        sponge.value = null;
        ctx.clearRect(0, 0, width, height);
        say(`Sparkly clean! It says: ${message.value.text}`);
    }
};

const onDown = (event) => {
    if (done.value) return;
    canvas.value.setPointerCapture(event.pointerId);
    last = point(event);
    rub(last, last);
    sponge.value = { x: last.px, y: last.py };
};

const onMove = (event) => {
    if (!last || done.value) return;
    const next = point(event);
    rub(last, next);
    last = next;
    sponge.value = { x: next.px, y: next.py };
    if (++strokes % 12 === 0) measure();
};

const onUp = () => {
    if (!last) return;
    last = null;
    sponge.value = null;
    if (!done.value) measure();
};
</script>

<template>
    <Head :title="`Whiteboard - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Wipe the Whiteboard 🧽" :back="route('classrooms.show', classroom.id)">
                <span class="rounded-full bg-white px-4 py-2 text-xl font-extrabold shadow">
                    🧼 {{ Math.min(100, Math.round((cleared / CLEAN_ENOUGH) * 100)) }}% clean
                </span>
            </ClassHeader>
        </template>

        <p class="mb-4 text-xl font-bold text-stone-600">
            Who scribbled all over the board?! Rub it clean with your finger to find the secret message.
        </p>

        <div class="mx-auto max-w-4xl">
            <div class="rounded-2xl border-[14px] border-stone-300 bg-stone-300 shadow-2xl">
                <div class="relative aspect-[4/3] overflow-hidden rounded-md bg-[#fbfbfa] sm:aspect-[16/10]">
                    <div class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center">
                        <span class="text-8xl sm:text-9xl" :class="done ? 'animate-pop' : ''">{{ message.emoji }}</span>
                        <span class="mt-2 font-hand text-5xl text-sky-700 sm:text-7xl">{{ message.text }}</span>
                    </div>

                    <canvas
                        ref="canvas"
                        class="absolute inset-0 h-full w-full touch-none"
                        :class="done ? 'pointer-events-none opacity-0 transition-opacity duration-700' : 'cursor-none'"
                        @pointerdown="onDown"
                        @pointermove="onMove"
                        @pointerup="onUp"
                        @pointercancel="onUp"
                        @pointerleave="onUp"
                    />

                    <span
                        v-if="sponge"
                        class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 text-7xl"
                        :style="{ left: sponge.x + 'px', top: sponge.y + 'px' }"
                    >
                        🧽
                    </span>
                </div>
            </div>
            <!-- The pen tray -->
            <div class="mx-auto -mt-1 flex h-6 w-3/4 items-center justify-center gap-6 rounded-b-xl bg-stone-400 shadow-md">
                <span class="h-2 w-12 rounded-full bg-rose-600" />
                <span class="h-2 w-12 rounded-full bg-blue-600" />
                <span class="h-2 w-12 rounded-full bg-green-600" />
            </div>

            <div class="mt-6 flex justify-center">
                <BigButton colour="bg-purple-500 hover:bg-purple-600" @click="newBoard">
                    {{ done ? 'Scribble again ✍️' : 'New mess ✍️' }}
                </BigButton>
            </div>
        </div>

        <Confetti v-if="done" :key="message.text" />
    </AuthenticatedLayout>
</template>
