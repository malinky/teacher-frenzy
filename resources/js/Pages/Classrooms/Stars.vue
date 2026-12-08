<script setup>
import BigButton from '@/Components/BigButton.vue';
import ClassHeader from '@/Components/ClassHeader.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { say } from '@/lib/speech';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    classroom: Object,
    pupils: Array,
    starOfTheWeek: Array,
    recent: Array,
});

const reasons = [
    { label: 'Kind', emoji: '💖' },
    { label: 'Tidy', emoji: '🧹' },
    { label: 'Great reading', emoji: '📚' },
    { label: 'Good listening', emoji: '👂' },
    { label: 'Hard work', emoji: '💪' },
    { label: 'Lovely drawing', emoji: '🎨' },
    { label: 'Helpful', emoji: '🤝' },
    { label: 'Just because', emoji: '⭐' },
];

const chosen = ref(null);
const justGiven = ref(null);

const leaderboard = computed(() =>
    [...props.pupils].filter((p) => p.stars_count > 0).sort((a, b) => b.stars_count - a.stars_count).slice(0, 5),
);

const give = (reason) => {
    const pupil = chosen.value;
    chosen.value = null;
    router.post(
        route('pupils.stars.store', pupil.id),
        { reason: reason?.label ?? null },
        {
            preserveScroll: true,
            onSuccess: () => {
                justGiven.value = pupil.id;
                setTimeout(() => (justGiven.value = null), 1200);
                say(reason ? `Gold star for ${pupil.name}, for being ${reason.label.toLowerCase()}!` : `Gold star for ${pupil.name}!`);
            },
        },
    );
};

const takeBack = (star) => {
    router.delete(route('stars.destroy', star.id), { preserveScroll: true });
};

const reasonEmoji = (label) => reasons.find((r) => r.label === label)?.emoji ?? '⭐';
</script>

<template>
    <Head :title="`Gold Stars - ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <ClassHeader :classroom="classroom" title="Gold Stars ⭐" :back="route('classrooms.show', classroom.id)" />
        </template>

        <p class="mb-4 text-xl font-bold text-stone-600">Tap a pupil to give them a gold star!</p>

        <div v-if="!pupils.length" class="rounded-3xl bg-white p-8 text-center text-2xl font-bold shadow">
            No pupils yet!
            <Link :href="route('classrooms.edit', classroom.id)" class="text-pink-600 underline">Add some names</Link>.
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                <button
                    v-for="pupil in pupils"
                    :key="pupil.id"
                    type="button"
                    class="relative flex flex-col items-center rounded-3xl border-b-8 border-amber-300 bg-white p-4 shadow-lg transition hover:-translate-y-1 active:scale-95"
                    @click="chosen = pupil"
                >
                    <span v-if="starOfTheWeek.includes(pupil.id)" class="absolute -top-5 animate-float text-4xl" title="Star of the Week">👑</span>
                    <span
                        class="text-6xl"
                        :class="justGiven === pupil.id ? 'animate-wiggle' : ''"
                    >
                        {{ justGiven === pupil.id ? '🌟' : '⭐' }}
                    </span>
                    <span class="mt-1 text-2xl font-extrabold">{{ pupil.name }}</span>
                    <span :key="pupil.stars_count" class="animate-pop text-xl font-extrabold text-amber-600">
                        {{ pupil.stars_count }} {{ pupil.stars_count === 1 ? 'star' : 'stars' }}
                    </span>
                </button>
            </div>

            <aside class="space-y-6">
                <section class="rounded-3xl bg-amber-100 p-5 shadow-lg ring-4 ring-amber-300">
                    <h2 class="text-2xl font-extrabold">👑 Star of the Week</h2>
                    <p v-if="starOfTheWeek.length" class="mt-2 text-3xl font-extrabold text-amber-700">
                        {{ pupils.filter((p) => starOfTheWeek.includes(p.id)).map((p) => p.name).join(' & ') }}
                    </p>
                    <p v-else class="mt-2 font-hand text-xl text-stone-500">Give some stars to find out!</p>
                </section>

                <section v-if="leaderboard.length" class="rounded-3xl bg-white p-5 shadow-lg">
                    <h2 class="text-2xl font-extrabold">Top stars</h2>
                    <ol class="mt-2 space-y-1">
                        <li v-for="(pupil, i) in leaderboard" :key="pupil.id" class="flex items-center gap-2 text-xl font-bold">
                            <span class="w-8">{{ ['🥇', '🥈', '🥉', '4.', '5.'][i] }}</span>
                            <span class="flex-1">{{ pupil.name }}</span>
                            <span class="text-amber-600">{{ pupil.stars_count }} ⭐</span>
                        </li>
                    </ol>
                </section>

                <section v-if="recent.length" class="rounded-3xl bg-white p-5 shadow-lg">
                    <h2 class="text-2xl font-extrabold">Just given</h2>
                    <ul class="mt-2 space-y-1">
                        <li v-for="star in recent" :key="star.id" class="flex items-center gap-2 text-lg">
                            <span>{{ reasonEmoji(star.reason) }}</span>
                            <span class="flex-1">
                                <b>{{ star.pupil.name }}</b>
                                <span v-if="star.reason" class="text-stone-500"> – {{ star.reason }}</span>
                            </span>
                            <button
                                type="button"
                                class="rounded-lg px-2 text-sm text-stone-400 hover:bg-rose-100 hover:text-rose-600"
                                title="Oops, take it back"
                                @click="takeBack(star)"
                            >
                                ↩️ undo
                            </button>
                        </li>
                    </ul>
                </section>
            </aside>
        </div>

        <div v-if="chosen" class="fixed inset-0 z-40 flex items-center justify-center bg-black/40 p-4" @click="chosen = null">
            <div class="w-full max-w-lg animate-pop rounded-3xl bg-white p-6 text-center shadow-2xl" @click.stop>
                <p class="text-6xl">⭐</p>
                <h2 class="text-3xl font-extrabold">A star for {{ chosen.name }}!</h2>
                <p class="text-lg text-stone-500">What for?</p>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <button
                        v-for="reason in reasons"
                        :key="reason.label"
                        type="button"
                        class="rounded-2xl bg-amber-100 px-3 py-3 text-xl font-bold transition hover:bg-amber-200 active:scale-95"
                        @click="give(reason)"
                    >
                        {{ reason.emoji }} {{ reason.label }}
                    </button>
                </div>
                <BigButton class="mt-4" colour="bg-stone-400 hover:bg-stone-500" @click="chosen = null">Cancel</BigButton>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
