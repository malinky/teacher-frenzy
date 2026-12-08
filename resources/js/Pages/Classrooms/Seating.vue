<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { colourFor } from '@/lib/colours';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    classroom: Object,
    pupils: Array,
});

const COLUMNS = 4;
const deskCount = computed(() => Math.max(12, Math.ceil((props.pupils.length + 1) / COLUMNS) * COLUMNS));

// seat number -> pupil id
const seats = ref({});
props.pupils.forEach((p) => {
    if (p.seat !== null && p.seat < 100) seats.value[p.seat] = p.id;
});

const selected = ref(null); // pupil id picked up by tapping
const dirty = ref(false);
const saving = ref(false);

const pupilById = (id) => props.pupils.find((p) => p.id === id);
const seatOf = (id) => Object.keys(seats.value).find((s) => seats.value[s] === id);
const unseated = computed(() => props.pupils.filter((p) => seatOf(p.id) === undefined));

const place = (pupilId, desk) => {
    const from = seatOf(pupilId);
    const sittingThere = seats.value[desk];
    const next = { ...seats.value };

    if (from !== undefined) delete next[from];
    // Swap: whoever sat at this desk moves to the old seat (or back to the tray).
    if (sittingThere !== undefined && sittingThere !== pupilId) {
        if (from !== undefined) next[from] = sittingThere;
    }
    next[desk] = pupilId;

    seats.value = next;
    selected.value = null;
    dirty.value = true;
};

const toTray = (pupilId) => {
    const from = seatOf(pupilId);
    if (from === undefined) return;
    const next = { ...seats.value };
    delete next[from];
    seats.value = next;
    selected.value = null;
    dirty.value = true;
};

const tapDesk = (desk) => {
    if (selected.value !== null) {
        place(selected.value, desk);
    } else if (seats.value[desk] !== undefined) {
        selected.value = seats.value[desk];
    }
};

const tapTrayPupil = (id) => {
    selected.value = selected.value === id ? null : id;
};

const onDragStart = (event, id) => {
    event.dataTransfer.setData('text/plain', String(id));
    event.dataTransfer.effectAllowed = 'move';
};

const onDropDesk = (event, desk) => {
    const id = Number(event.dataTransfer.getData('text/plain'));
    if (id) place(id, desk);
};

const onDropTray = (event) => {
    const id = Number(event.dataTransfer.getData('text/plain'));
    if (id) toTray(id);
};

const shuffle = () => {
    const ids = props.pupils.map((p) => p.id).sort(() => Math.random() - 0.5);
    const desks = Array.from({ length: deskCount.value }, (_, i) => i).sort(() => Math.random() - 0.5);
    seats.value = Object.fromEntries(ids.map((id, i) => [desks[i], id]));
    selected.value = null;
    dirty.value = true;
};

const clearAll = () => {
    seats.value = {};
    selected.value = null;
    dirty.value = true;
};

const save = () => {
    saving.value = true;
    router.put(
        route('classrooms.seating.update', props.classroom.id),
        {
            seats: props.pupils.map((p) => {
                const s = seatOf(p.id);
                return { id: p.id, seat: s === undefined ? null : Number(s) };
            }),
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => (dirty.value = false),
            onFinish: () => (saving.value = false),
        },
    );
};

const colour = computed(() => colourFor(props.classroom.colour));
</script>

<template>
    <Head :title="`Seating Plan - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Seating Plan 🪑" :back="route('classrooms.show', classroom.id)">
                <BigButton colour="bg-purple-500 hover:bg-purple-600" @click="shuffle">🔀 Shuffle</BigButton>
                <BigButton colour="bg-stone-400 hover:bg-stone-500" @click="clearAll">Clear</BigButton>
                <BigButton colour="bg-emerald-500 hover:bg-emerald-600" :disabled="!dirty || saving" @click="save">
                    {{ dirty ? 'Save 💾' : 'Saved ✓' }}
                </BigButton>
            </ClassHeader>
        </template>

        <div v-if="!pupils.length" class="rounded-3xl bg-white p-8 text-center text-2xl font-bold shadow">
            No pupils yet!
            <Link :href="route('classrooms.edit', classroom.id)" class="text-pink-600 underline">Add some names</Link>.
        </div>

        <template v-else>
            <p class="mb-4 text-xl font-bold text-stone-600">
                Drag a pupil to a desk, or tap a pupil and then tap a desk.
            </p>

            <!-- Pupils waiting for a seat -->
            <div
                class="mb-6 min-h-24 rounded-3xl border-4 border-dashed border-stone-300 bg-white/70 p-4"
                @dragover.prevent
                @drop.prevent="onDropTray"
                @click.self="selected !== null && toTray(selected)"
            >
                <p class="mb-2 font-bold text-stone-500">
                    🎒 Waiting for a seat
                    <span v-if="selected !== null && seatOf(selected) !== undefined" class="text-pink-600">(tap here to stand them up)</span>
                </p>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="pupil in unseated"
                        :key="pupil.id"
                        type="button"
                        draggable="true"
                        class="cursor-grab rounded-full px-4 py-2 text-xl font-bold shadow transition active:cursor-grabbing"
                        :class="selected === pupil.id ? 'scale-110 animate-wiggle bg-pink-500 text-white' : 'bg-amber-100'"
                        @dragstart="onDragStart($event, pupil.id)"
                        @click="tapTrayPupil(pupil.id)"
                    >
                        {{ pupil.name }}
                    </button>
                    <span v-if="!unseated.length" class="font-hand text-xl text-stone-400">Everyone has a seat! 🎉</span>
                </div>
            </div>

            <!-- The classroom -->
            <div class="rounded-3xl bg-amber-50 p-4 shadow-xl ring-8 ring-amber-700/70 sm:p-8">
                <div class="mb-8 flex items-end justify-between gap-4">
                    <div class="chalk flex-1 rounded-xl border-4 border-amber-800 px-4 py-3 text-center font-hand text-3xl text-white sm:max-w-md">
                        Welcome {{ classroom.name }}! {{ classroom.emoji }}
                    </div>
                    <div class="flex flex-col items-center">
                        <span class="text-5xl">👩‍🏫</span>
                        <div class="rounded-lg bg-amber-700 px-6 py-2 font-bold text-white shadow">Teacher</div>
                    </div>
                </div>

                <div class="grid grid-cols-4 gap-3 sm:gap-6">
                    <div
                        v-for="desk in deskCount"
                        :key="desk - 1"
                        class="flex min-h-24 cursor-pointer flex-col items-center justify-end rounded-xl border-b-8 border-amber-700 bg-amber-300 p-2 shadow-md transition hover:bg-amber-200"
                        :class="selected !== null && seats[desk - 1] === undefined ? 'ring-4 ring-pink-300' : ''"
                        @click="tapDesk(desk - 1)"
                        @dragover.prevent
                        @drop.prevent="onDropDesk($event, desk - 1)"
                    >
                        <template v-if="seats[desk - 1] !== undefined">
                            <span
                                :key="seats[desk - 1]"
                                draggable="true"
                                class="flex animate-pop cursor-grab flex-col items-center"
                                :class="selected === seats[desk - 1] ? 'animate-wiggle' : ''"
                                @dragstart="onDragStart($event, seats[desk - 1])"
                            >
                                <span class="text-3xl">🧒</span>
                                <span
                                    class="max-w-full truncate rounded-full px-3 text-lg font-extrabold shadow-sm"
                                    :class="selected === seats[desk - 1] ? 'bg-pink-500 text-white' : 'bg-white'"
                                >
                                    {{ pupilById(seats[desk - 1])?.name }}
                                </span>
                            </span>
                        </template>
                        <span v-else class="text-2xl text-amber-600/60">🪑</span>
                    </div>
                </div>
            </div>
        </template>
    </AuthenticatedLayout>
</template>
