<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import Confetti from '@/Components/Confetti.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    classroom: Object,
    pupils: Array,
    today: Object, // { pupilId: present }
    history: Array,
});

const alreadyTaken = Object.keys(props.today).length > 0;
const present = ref(new Set(props.pupils.filter((p) => props.today[p.id]).map((p) => p.id)));
const saving = ref(false);
const done = ref(false);

const hereCount = computed(() => present.value.size);
const awayCount = computed(() => props.pupils.length - present.value.size);

const todayLabel = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });

const toggle = (pupil) => {
    const next = new Set(present.value);
    if (next.has(pupil.id)) {
        next.delete(pupil.id);
    } else {
        next.add(pupil.id);
        say(`Good morning, ${pupil.name}!`);
    }
    present.value = next;
};

const everyone = () => {
    present.value = new Set(props.pupils.map((p) => p.id));
    say('Good morning, everyone!');
};

const save = () => {
    saving.value = true;
    router.post(
        route('classrooms.register.store', props.classroom.id),
        { present: [...present.value] },
        {
            preserveScroll: true,
            onSuccess: () => {
                done.value = true;
                say(`Register done! ${hereCount.value} here and ${awayCount.value} away.`);
            },
            onFinish: () => (saving.value = false),
        },
    );
};

const shortDate = (date) =>
    new Date(date + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
</script>

<template>
    <Head :title="`Register - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="The Register 📋" :back="route('classrooms.show', classroom.id)" />
        </template>

        <div class="chalk mb-6 rounded-3xl border-8 border-amber-700 p-5 text-center text-white shadow-lg">
            <p class="font-hand text-4xl">{{ todayLabel }}</p>
            <p class="mt-1 text-xl text-white/80">
                Tap each pupil who is here today.
                <span v-if="alreadyTaken" class="block text-amber-200">You already took the register today. You can change it!</span>
            </p>
        </div>

        <div v-if="!pupils.length" class="rounded-3xl bg-white p-8 text-center text-2xl font-bold shadow">
            No pupils yet!
            <Link :href="route('classrooms.edit', classroom.id)" class="text-pink-600 underline">Add some names</Link>.
        </div>

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            <button
                v-for="pupil in pupils"
                :key="pupil.id + (present.has(pupil.id) ? '-in' : '-out')"
                type="button"
                class="flex animate-pop flex-col items-center rounded-3xl border-b-8 p-5 shadow-lg transition active:scale-95"
                :class="present.has(pupil.id)
                    ? 'border-emerald-600 bg-emerald-400 text-white'
                    : 'border-stone-200 bg-white text-stone-700 hover:bg-stone-50'"
                @click="toggle(pupil)"
            >
                <span class="text-5xl">{{ present.has(pupil.id) ? '✅' : '🙂' }}</span>
                <span class="mt-2 text-3xl font-extrabold">{{ pupil.name }}</span>
                <span class="text-lg font-bold" :class="present.has(pupil.id) ? 'text-emerald-50' : 'text-stone-400'">
                    {{ present.has(pupil.id) ? 'Here!' : 'Not ticked yet' }}
                </span>
            </button>
        </div>

        <div
            v-if="pupils.length"
            class="sticky bottom-4 mt-8 flex flex-wrap items-center justify-center gap-4 rounded-3xl bg-white/90 p-4 shadow-xl backdrop-blur"
        >
            <span class="text-2xl font-extrabold text-emerald-600">✅ {{ hereCount }} here</span>
            <span class="text-2xl font-extrabold text-rose-500">❌ {{ awayCount }} away</span>
            <BigButton colour="bg-sky-500 hover:bg-sky-600" @click="everyone">Everyone's here</BigButton>
            <BigButton colour="bg-emerald-500 hover:bg-emerald-600" :disabled="saving" @click="save">
                Done! 🎉
            </BigButton>
        </div>

        <section v-if="history.length" class="lined-paper mt-8 rounded-3xl p-6 pl-16 shadow-lg">
            <h2 class="text-2xl font-extrabold">Last few days</h2>
            <ul class="font-hand text-2xl leading-[48px]">
                <li v-for="day in history" :key="day.date">
                    {{ shortDate(day.date) }}: ✅ {{ day.here }} here, ❌ {{ day.away }} away
                </li>
            </ul>
        </section>

        <template v-if="done">
            <Confetti />
            <div class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" @click="done = false">
                <div class="animate-pop rounded-3xl bg-white p-8 text-center shadow-2xl" @click.stop>
                    <p class="text-7xl">📋</p>
                    <h2 class="mt-2 text-4xl font-extrabold">Register done!</h2>
                    <p class="mt-2 text-3xl font-bold">
                        <span class="text-emerald-600">{{ hereCount }} here</span>,
                        <span class="text-rose-500">{{ awayCount }} away</span>
                    </p>
                    <div class="mt-6 flex justify-center gap-3">
                        <BigButton colour="bg-stone-400 hover:bg-stone-500" @click="done = false">Change it</BigButton>
                        <BigButton :href="route('classrooms.show', classroom.id)">Back to class</BigButton>
                    </div>
                </div>
            </div>
        </template>
    </AuthenticatedLayout>
</template>
