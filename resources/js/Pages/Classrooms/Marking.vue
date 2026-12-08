<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import Confetti from '@/Components/Confetti.vue';
import MarkingSheet from '@/Components/MarkingSheet.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    classroom: Object,
    game: String,
    sheets: Array,
});

const title = computed(() => (props.game === 'maths' ? 'Mark the Maths ➕' : 'Mark the Spelling ✏️'));

const current = ref(0);
const marks = ref([]);
const checked = ref(false);
const rightMarks = ref(0);
const totalMarks = ref(0);

const sheet = computed(() => props.sheets[current.value]);
const finished = computed(() => current.value >= props.sheets.length);
const allMarked = computed(() => marks.value.length > 0 && marks.value.every((m) => m !== null));

const startSheet = () => {
    marks.value = sheet.value ? sheet.value.items.map(() => null) : [];
    checked.value = false;
};

const reset = () => {
    current.value = 0;
    rightMarks.value = 0;
    totalMarks.value = 0;
    startSheet();
};

reset();

const mark = (i, value) => {
    marks.value[i] = value;
};

const handBack = () => {
    checked.value = true;
    const right = sheet.value.items.filter((item, i) => marks.value[i] === item.is_correct).length;
    rightMarks.value += right;
    totalMarks.value += sheet.value.items.length;
    say(right === sheet.value.items.length ? 'Perfect marking!' : 'Let\'s see what you missed.');
};

const next = () => {
    current.value++;
    if (finished.value) {
        finish();
    } else {
        startSheet();
    }
};

const finish = () => {
    say(`All done! You marked ${rightMarks.value} out of ${totalMarks.value} right!`);
    router.post(
        route('classrooms.results.store', props.classroom.id),
        { game: props.game, score: rightMarks.value, total: totalMarks.value },
        { preserveState: true, preserveScroll: true },
    );
};

const playAgain = () => {
    router.reload({ only: ['sheets'], onSuccess: reset });
};
</script>

<template>
    <Head :title="`${game === 'maths' ? 'Maths' : 'Spelling'} - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" :title="title" :back="route('classrooms.show', classroom.id)" />
        </template>

        <div v-if="!sheets.length" class="rounded-3xl bg-white p-8 text-center text-2xl font-bold shadow">
            No pupils, so no homework to mark!
            <Link :href="route('classrooms.edit', classroom.id)" class="text-pink-600 underline">Add some names</Link>.
        </div>

        <template v-else-if="!finished">
            <div class="mb-4 flex items-center justify-between gap-4">
                <p class="text-xl font-bold text-stone-600">
                    {{ game === 'maths' ? 'Are the sums right?' : 'Are the words spelt right?' }}
                    Tick ✔️ or cross ❌ each one.
                </p>
                <p class="shrink-0 rounded-full bg-white px-4 py-1 text-xl font-extrabold shadow">
                    📄 {{ current + 1 }} of {{ sheets.length }}
                </p>
            </div>

            <div class="mx-auto max-w-3xl">
                <MarkingSheet
                    :key="current"
                    class="animate-rise"
                    :sheet="sheet"
                    :marks="marks"
                    :checked="checked"
                    :game="game"
                    @mark="mark"
                />

                <div class="mt-6 flex justify-center">
                    <BigButton v-if="!checked" :disabled="!allMarked" colour="bg-sky-500 hover:bg-sky-600" @click="handBack">
                        Hand it back ✋
                    </BigButton>
                    <BigButton v-else colour="bg-emerald-500 hover:bg-emerald-600" @click="next">
                        {{ current + 1 < sheets.length ? 'Next pupil ➡️' : 'Finish 🏁' }}
                    </BigButton>
                </div>
            </div>
        </template>

        <template v-else>
            <Confetti v-if="rightMarks === totalMarks" />
            <div class="mx-auto max-w-xl animate-pop rounded-3xl bg-white p-8 text-center shadow-2xl">
                <p class="text-8xl">{{ rightMarks === totalMarks ? '🏆' : '🍎' }}</p>
                <h2 class="mt-2 text-4xl font-extrabold">All marked!</h2>
                <p class="mt-2 text-2xl">
                    You marked <span class="font-extrabold text-emerald-600">{{ rightMarks }}</span>
                    out of <span class="font-extrabold">{{ totalMarks }}</span> right.
                </p>
                <p class="mt-1 font-hand text-2xl text-stone-500">
                    {{ rightMarks === totalMarks ? 'You are a brilliant teacher!' : 'Great work, teacher!' }}
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <BigButton colour="bg-sky-500 hover:bg-sky-600" @click="playAgain">More homework 📚</BigButton>
                    <BigButton :href="route('classrooms.show', classroom.id)">Back to class</BigButton>
                </div>
            </div>
        </template>
    </AuthenticatedLayout>
</template>
