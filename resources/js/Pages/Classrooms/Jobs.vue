<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import Confetti from '@/Components/Confetti.vue';
import InputError from '@/Components/InputError.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    classroom: Object,
    pupils: Array,
    jobs: Array,
    emojis: Array,
});

const choosingFor = ref(null); // job we're picking a pupil for
const adding = ref(false);
const celebrate = ref(false);

const addForm = useForm({ name: '', emoji: props.emojis[0] });

const pupilName = (id) => props.pupils.find((p) => p.id === id)?.name;
const doneCount = computed(() => props.jobs.filter((j) => j.done).length);

const options = { preserveScroll: true, preserveState: true };

const assign = (job, pupil) => {
    choosingFor.value = null;
    router.patch(route('classrooms.jobs.update', [props.classroom.id, job.id]), { pupil_id: pupil?.id ?? null }, {
        ...options,
        onSuccess: () => pupil && say(`${pupil.name}, you're the ${job.name.toLowerCase()} today!`),
    });
};

const toggleDone = (job) => {
    const done = !job.done;
    router.patch(route('classrooms.jobs.update', [props.classroom.id, job.id]), { done }, {
        ...options,
        onSuccess: () => {
            if (!done) return;
            const name = pupilName(job.pupil_id);
            if (doneCount.value === props.jobs.length) {
                celebrate.value = true;
                setTimeout(() => (celebrate.value = false), 3500);
                say('All the jobs are done! The classroom is spotless!');
            } else {
                say(name ? `Well done, ${name}!` : 'Job done!');
            }
        },
    });
};

const shuffle = () => {
    router.post(route('classrooms.jobs.shuffle', props.classroom.id), {}, {
        ...options,
        onSuccess: () => say('New jobs for everyone!'),
    });
};

const addJob = () => {
    addForm.post(route('classrooms.jobs.store', props.classroom.id), {
        ...options,
        onSuccess: () => {
            adding.value = false;
            addForm.reset();
        },
    });
};

const removeJob = (job) => {
    if (!confirm(`Remove the ${job.name} job?`)) return;
    router.delete(route('classrooms.jobs.destroy', [props.classroom.id, job.id]), options);
};
</script>

<template>
    <Head :title="`Classroom Jobs - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Classroom Jobs 🧹" :back="route('classrooms.show', classroom.id)">
                <BigButton colour="bg-purple-500 hover:bg-purple-600" :disabled="!pupils.length" @click="shuffle">🔀 Shuffle</BigButton>
                <BigButton colour="bg-sky-500 hover:bg-sky-600" @click="adding = true">➕ Job</BigButton>
            </ClassHeader>
        </template>

        <div v-if="!pupils.length" class="mb-6 rounded-3xl bg-amber-100 p-6 text-center text-2xl font-bold ring-4 ring-amber-300">
            Add some pupils so they can have jobs!
            <Link :href="route('classrooms.edit', classroom.id)" class="text-pink-600 underline">Add names</Link>
        </div>

        <div class="mb-6 rounded-3xl bg-white p-4 shadow">
            <div class="flex items-center justify-between text-xl font-extrabold">
                <span>{{ doneCount }} of {{ jobs.length }} jobs done today</span>
                <span v-if="jobs.length && doneCount === jobs.length">✨ Spotless! ✨</span>
            </div>
            <div class="mt-2 h-4 overflow-hidden rounded-full bg-stone-100">
                <div
                    class="h-full rounded-full bg-emerald-400 transition-all duration-500"
                    :style="{ width: jobs.length ? (doneCount / jobs.length) * 100 + '%' : 0 }"
                />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div
                v-for="job in jobs"
                :key="job.id"
                class="relative flex flex-col items-center rounded-3xl border-b-8 p-4 text-center shadow-lg transition"
                :class="job.done ? 'border-emerald-600 bg-emerald-100' : 'border-stone-200 bg-white'"
            >
                <button
                    type="button"
                    class="absolute right-2 top-2 rounded-lg px-2 text-stone-300 hover:bg-rose-100 hover:text-rose-500"
                    title="Remove job"
                    @click="removeJob(job)"
                >
                    ✖
                </button>

                <span class="text-6xl" :class="job.done ? 'animate-wiggle' : ''">{{ job.emoji }}</span>
                <h2 class="mt-1 text-2xl font-extrabold leading-tight">{{ job.name }}</h2>

                <button
                    type="button"
                    class="mt-3 w-full rounded-2xl px-3 py-2 text-xl font-bold transition"
                    :class="job.pupil_id ? 'bg-amber-100 hover:bg-amber-200' : 'border-2 border-dashed border-stone-300 text-stone-400 hover:bg-stone-50'"
                    :disabled="!pupils.length"
                    @click="choosingFor = job"
                >
                    {{ pupilName(job.pupil_id) ?? 'Choose someone' }}
                </button>

                <button
                    type="button"
                    class="mt-3 flex h-16 w-full items-center justify-center gap-2 rounded-2xl border-b-4 text-2xl font-extrabold transition active:scale-95"
                    :class="job.done
                        ? 'border-emerald-700 bg-emerald-500 text-white'
                        : 'border-stone-300 bg-stone-100 text-stone-500 hover:bg-emerald-50'"
                    @click="toggleDone(job)"
                >
                    {{ job.done ? '✅ Done!' : '⬜ Not done' }}
                </button>
            </div>
        </div>

        <!-- Pick a pupil -->
        <div v-if="choosingFor" class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" @click="choosingFor = null">
            <div class="max-h-[85vh] w-full max-w-lg animate-pop overflow-y-auto rounded-3xl bg-white p-6 text-center shadow-2xl" @click.stop>
                <p class="text-6xl">{{ choosingFor.emoji }}</p>
                <h2 class="text-3xl font-extrabold">Who's the {{ choosingFor.name.toLowerCase() }}?</h2>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <button
                        v-for="pupil in pupils"
                        :key="pupil.id"
                        type="button"
                        class="rounded-2xl px-3 py-3 text-xl font-bold transition active:scale-95"
                        :class="choosingFor.pupil_id === pupil.id ? 'bg-pink-400 text-white' : 'bg-amber-100 hover:bg-amber-200'"
                        @click="assign(choosingFor, pupil)"
                    >
                        {{ pupil.name }}
                    </button>
                </div>
                <div class="mt-4 flex justify-center gap-3">
                    <BigButton v-if="choosingFor.pupil_id" colour="bg-stone-400 hover:bg-stone-500" @click="assign(choosingFor, null)">Nobody</BigButton>
                    <BigButton colour="bg-stone-400 hover:bg-stone-500" @click="choosingFor = null">Cancel</BigButton>
                </div>
            </div>
        </div>

        <!-- Add a job -->
        <div v-if="adding" class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" @click="adding = false">
            <form class="w-full max-w-lg animate-pop rounded-3xl bg-white p-6 shadow-2xl" @click.stop @submit.prevent="addJob">
                <h2 class="text-center text-3xl font-extrabold">A new job</h2>
                <input
                    v-model="addForm.name"
                    class="mt-4 w-full rounded-2xl border-4 border-stone-200 px-4 py-3 text-2xl font-bold focus:border-pink-400 focus:ring-0"
                    placeholder="Hamster feeder"
                    maxlength="40"
                    autofocus
                />
                <InputError class="mt-2" :message="addForm.errors.name" />
                <div class="mt-4 grid grid-cols-8 gap-2">
                    <button
                        v-for="emoji in emojis"
                        :key="emoji"
                        type="button"
                        class="flex aspect-square items-center justify-center rounded-xl text-3xl"
                        :class="addForm.emoji === emoji ? 'bg-amber-200 ring-4 ring-amber-400' : 'bg-stone-100'"
                        @click="addForm.emoji = emoji"
                    >
                        {{ emoji }}
                    </button>
                </div>
                <div class="mt-5 flex justify-center gap-3">
                    <BigButton colour="bg-stone-400 hover:bg-stone-500" @click="adding = false">Cancel</BigButton>
                    <BigButton type="submit" colour="bg-emerald-500 hover:bg-emerald-600" :disabled="addForm.processing">Add job</BigButton>
                </div>
            </form>
        </div>

        <Confetti v-if="celebrate" />
    </AuthenticatedLayout>
</template>
