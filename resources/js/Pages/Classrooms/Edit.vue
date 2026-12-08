<script setup>
import BackLink from '@/Components/BackLink.vue';
import BigButton from '@/Components/BigButton.vue';
import ColourPicker from '@/Components/ColourPicker.vue';
import EmojiPicker from '@/Components/EmojiPicker.vue';
import InputError from '@/Components/InputError.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({ classroom: Object, pupils: Array, emojis: Array, colours: Array });

const form = useForm({
    name: props.classroom.name,
    emoji: props.classroom.emoji,
    colour: props.classroom.colour,
});

const pupilForm = useForm({ name: '' });

const addPupil = () => {
    if (!pupilForm.name.trim()) return;
    pupilForm.post(route('classrooms.pupils.store', props.classroom.id), {
        preserveScroll: true,
        onSuccess: () => pupilForm.reset(),
    });
};

const renamePupil = (pupil, name) => {
    name = name.trim();
    if (!name || name === pupil.name) return;
    router.patch(route('classrooms.pupils.update', [props.classroom.id, pupil.id]), { name }, { preserveScroll: true });
};

const removePupil = (pupil) => {
    if (!confirm(`Take ${pupil.name} out of the class?`)) return;
    router.delete(route('classrooms.pupils.destroy', [props.classroom.id, pupil.id]), { preserveScroll: true });
};

const deleteClass = () => {
    if (!confirm(`Delete the whole ${props.classroom.name} class? This can't be undone.`)) return;
    router.delete(route('classrooms.destroy', props.classroom.id));
};
</script>

<template>
    <Head :title="`Edit ${classroom.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <BackLink :href="route('classrooms.show', classroom.id)" />
                <h1 class="text-4xl font-extrabold">Change {{ classroom.emoji }} {{ classroom.name }}</h1>
            </div>
        </template>

        <div class="grid gap-6 lg:grid-cols-2">
            <form class="space-y-6 rounded-3xl bg-white p-6 shadow-lg" @submit.prevent="form.put(route('classrooms.update', classroom.id))">
                <div>
                    <label class="text-2xl font-extrabold" for="name">Class name</label>
                    <input
                        id="name"
                        v-model="form.name"
                        class="mt-2 w-full rounded-2xl border-4 border-stone-200 px-4 py-3 text-3xl font-bold focus:border-pink-400 focus:ring-0"
                        maxlength="40"
                    />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>
                <div>
                    <h2 class="mb-2 text-2xl font-extrabold">Animal</h2>
                    <EmojiPicker v-model="form.emoji" :emojis="emojis" />
                </div>
                <div>
                    <h2 class="mb-2 text-2xl font-extrabold">Colour</h2>
                    <ColourPicker v-model="form.colour" :colours="colours" />
                </div>
                <BigButton type="submit" class="w-full" :disabled="form.processing">Save 💾</BigButton>
            </form>

            <div class="space-y-6">
                <section class="rounded-3xl bg-white p-6 shadow-lg">
                    <h2 class="text-2xl font-extrabold">Pupils ({{ pupils.length }})</h2>
                    <form class="mt-3 flex gap-2" @submit.prevent="addPupil">
                        <input
                            v-model="pupilForm.name"
                            class="min-w-0 flex-1 rounded-2xl border-4 border-stone-200 px-4 py-2 text-2xl font-bold focus:border-pink-400 focus:ring-0"
                            placeholder="New pupil's name…"
                            maxlength="30"
                        />
                        <BigButton type="submit" colour="bg-emerald-500 hover:bg-emerald-600" :disabled="pupilForm.processing">
                            Add
                        </BigButton>
                    </form>
                    <InputError class="mt-2" :message="pupilForm.errors.name" />

                    <ul class="mt-4 space-y-2">
                        <li
                            v-for="pupil in pupils"
                            :key="pupil.id"
                            class="flex items-center gap-2 rounded-2xl bg-amber-50 p-2"
                        >
                            <input
                                :value="pupil.name"
                                class="min-w-0 flex-1 rounded-xl border-0 bg-transparent text-xl font-bold focus:bg-white focus:ring-2 focus:ring-pink-300"
                                maxlength="30"
                                @change="renamePupil(pupil, $event.target.value)"
                                @keydown.enter="$event.target.blur()"
                            />
                            <button
                                type="button"
                                class="rounded-xl bg-white px-3 py-2 hover:bg-rose-100"
                                title="Remove pupil"
                                @click="removePupil(pupil)"
                            >
                                🗑️
                            </button>
                        </li>
                    </ul>
                    <p class="mt-3 font-hand text-lg text-stone-400">Tap a name to change it.</p>
                </section>

                <section class="rounded-3xl bg-rose-50 p-6 ring-2 ring-rose-200">
                    <h2 class="text-xl font-extrabold text-rose-700">Delete this class</h2>
                    <p class="text-stone-600">This removes the pupils, registers and stars too.</p>
                    <BigButton class="mt-3" colour="bg-rose-500 hover:bg-rose-600" @click="deleteClass">Delete class</BigButton>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
