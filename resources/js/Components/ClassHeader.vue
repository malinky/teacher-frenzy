<script setup>
import BackLink from '@/Components/BackLink.vue';
import { colourFor } from '@/lib/colours';
import { computed } from 'vue';

const props = defineProps({
    classroom: Object,
    title: String,
    back: String,
});

const colour = computed(() => colourFor(props.classroom.colour));
</script>

<template>
    <div class="flex flex-wrap items-center gap-4">
        <BackLink v-if="back" :href="back" />
        <div
            class="flex h-16 w-16 items-center justify-center rounded-2xl text-4xl shadow-md"
            :class="colour.solid"
        >
            {{ classroom.emoji }}
        </div>
        <div>
            <p class="text-lg font-bold leading-none" :class="colour.text">{{ classroom.name }}</p>
            <h1 class="text-4xl font-extrabold leading-tight">{{ title }}</h1>
        </div>
        <div class="ml-auto flex gap-2">
            <slot />
        </div>
    </div>
</template>
