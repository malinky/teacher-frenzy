<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { colourFor } from '@/lib/colours';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ classrooms: Array });
</script>

<template>
    <Head title="My Classes" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-4xl font-extrabold sm:text-5xl">
                Good morning, {{ $page.props.auth.user.name }}! 👋
            </h1>
            <p class="mt-1 font-hand text-2xl text-stone-600">Which class are you teaching today?</p>
        </template>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="(classroom, i) in classrooms"
                :key="classroom.id"
                :href="route('classrooms.show', classroom.id)"
                class="group animate-rise overflow-hidden rounded-3xl bg-white shadow-lg ring-4 transition hover:-translate-y-1 hover:shadow-xl"
                :class="colourFor(classroom.colour).ring"
                :style="{ animationDelay: i * 60 + 'ms' }"
            >
                <div class="flex h-32 items-center justify-center text-7xl" :class="colourFor(classroom.colour).solid">
                    <span class="transition group-hover:animate-wiggle">{{ classroom.emoji }}</span>
                </div>
                <div class="p-4 text-center">
                    <h2 class="text-3xl font-extrabold">{{ classroom.name }}</h2>
                    <p class="font-bold text-stone-500">
                        {{ classroom.pupils_count }} {{ classroom.pupils_count === 1 ? 'pupil' : 'pupils' }}
                    </p>
                </div>
            </Link>

            <Link
                :href="route('classrooms.create')"
                class="flex min-h-56 flex-col items-center justify-center gap-2 rounded-3xl border-4 border-dashed border-stone-300 bg-white/60 text-stone-500 transition hover:border-pink-400 hover:bg-white hover:text-pink-600"
            >
                <span class="text-6xl">➕</span>
                <span class="text-2xl font-extrabold">New Class</span>
            </Link>
        </div>
    </AuthenticatedLayout>
</template>
