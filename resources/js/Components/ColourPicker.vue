<script setup>
import { colourFor } from '@/lib/colours';

const model = defineModel();
defineProps({ colours: Array });
</script>

<template>
    <div class="flex flex-wrap gap-3">
        <button
            v-for="name in colours"
            :key="name"
            type="button"
            class="h-12 w-12 rounded-full shadow transition hover:scale-110"
            :class="[colourFor(name).solid, model === name ? 'scale-110 ring-4 ring-offset-2 ' + colourFor(name).ring : '']"
            :title="name"
            @click="model = name"
        >
            <span v-if="model === name" class="text-xl text-white">✓</span>
        </button>
    </div>
</template>
