<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-xl border-2 border-stone-200 text-lg shadow-sm focus:border-pink-400 focus:ring-pink-300"
        v-model="model"
        ref="input"
    />
</template>
