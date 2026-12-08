<script setup>
import { usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const page = usePage();
const message = ref(null);
let timer;

watch(
    () => page.props.flash?.success,
    (value) => {
        if (!value) return;
        message.value = value;
        clearTimeout(timer);
        timer = setTimeout(() => (message.value = null), 3000);
    },
    { immediate: true },
);
</script>

<template>
    <Transition
        enter-from-class="translate-y-8 opacity-0"
        enter-active-class="transition duration-300"
        leave-to-class="translate-y-8 opacity-0"
        leave-active-class="transition duration-300"
    >
        <div
            v-if="message"
            class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-full bg-emerald-500 px-6 py-3 text-xl font-bold text-white shadow-xl"
        >
            {{ message }}
        </div>
    </Transition>
</template>
