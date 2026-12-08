<script setup>
import BackLink from '@/Components/BackLink.vue';
import BigButton from '@/Components/BigButton.vue';
import ColourPicker from '@/Components/ColourPicker.vue';
import EmojiPicker from '@/Components/EmojiPicker.vue';
import InputError from '@/Components/InputError.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { colourFor } from '@/lib/colours';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ emojis: Array, colours: Array });

const form = useForm({
    name: '',
    emoji: props.emojis[0],
    colour: props.colours[0],
    pupils: [],
});

const newPupil = ref('');

const addPupil = () => {
    const name = newPupil.value.trim();
    if (name && !form.pupils.includes(name)) form.pupils.push(name);
    newPupil.value = '';
};

const submit = () => {
    addPupil();
    form.post(route('classrooms.store'));
};
</script>

<template>
    <Head title="New Class" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <BackLink :href="route('dashboard')" />
                <h1 class="text-4xl font-extrabold">Make a new class ✨</h1>
            </div>
        </template>

        <form class="grid gap-6 lg:grid-cols-2" @submit.prevent="submit">
            <div class="space-y-6">
                <section class="rounded-3xl bg-white p-6 shadow-lg">
                    <label class="text-2xl font-extrabold" for="name">1. What's your class called?</label>
                    <input
                        id="name"
                        v-model="form.name"
                        class="mt-3 w-full rounded-2xl border-4 border-stone-200 px-4 py-3 text-3xl font-bold focus:border-pink-400 focus:ring-0"
                        placeholder="Pandas"
                        maxlength="40"
                        autofocus
                    />
                    <InputError class="mt-2" :message="form.errors.name" />
                </section>

                <section class="rounded-3xl bg-white p-6 shadow-lg">
                    <h2 class="mb-3 text-2xl font-extrabold">2. Pick an animal</h2>
                    <EmojiPicker v-model="form.emoji" :emojis="emojis" />
                </section>

                <section class="rounded-3xl bg-white p-6 shadow-lg">
                    <h2 class="mb-3 text-2xl font-extrabold">3. Pick a colour</h2>
                    <ColourPicker v-model="form.colour" :colours="colours" />
                </section>
            </div>

            <div class="space-y-6">
                <section class="rounded-3xl bg-white p-6 shadow-lg">
                    <h2 class="text-2xl font-extrabold">4. Who's in your class?</h2>
                    <div class="mt-3 flex gap-2">
                        <input
                            v-model="newPupil"
                            class="min-w-0 flex-1 rounded-2xl border-4 border-stone-200 px-4 py-2 text-2xl font-bold focus:border-pink-400 focus:ring-0"
                            placeholder="Type a name…"
                            maxlength="30"
                            @keydown.enter.prevent="addPupil"
                        />
                        <BigButton colour="bg-emerald-500 hover:bg-emerald-600" @click="addPupil">Add</BigButton>
                    </div>
                    <InputError class="mt-2" :message="form.errors.pupils" />

                    <div class="mt-4 flex flex-wrap gap-2">
                        <span
                            v-for="(name, i) in form.pupils"
                            :key="name"
                            class="inline-flex animate-pop items-center gap-2 rounded-full bg-amber-100 py-1 pl-4 pr-1 text-xl font-bold"
                        >
                            {{ name }}
                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-base hover:bg-rose-100"
                                @click="form.pupils.splice(i, 1)"
                            >
                                ✖️
                            </button>
                        </span>
                        <p v-if="!form.pupils.length" class="font-hand text-xl text-stone-400">
                            No pupils yet. Add some names!
                        </p>
                    </div>
                </section>

                <section
                    class="rounded-3xl p-6 text-center shadow-lg"
                    :class="colourFor(form.colour).soft"
                >
                    <p class="font-bold text-stone-500">Your class will look like this:</p>
                    <div
                        class="mx-auto mt-3 flex h-28 w-28 items-center justify-center rounded-3xl text-7xl shadow-md"
                        :class="colourFor(form.colour).solid"
                    >
                        {{ form.emoji }}
                    </div>
                    <p class="mt-2 text-4xl font-extrabold" :class="colourFor(form.colour).text">
                        {{ form.name || 'Your class' }}
                    </p>
                    <BigButton type="submit" class="mt-4 w-full" :disabled="form.processing">
                        Make my class! 🎉
                    </BigButton>
                </section>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
