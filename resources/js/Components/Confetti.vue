<script setup>
// A burst of falling sweets and stars, no library needed.
const pieces = Array.from({ length: 40 }, (_, i) => ({
    id: i,
    emoji: ['⭐', '🎉', '🌟', '💖', '🍭', '✨', '🎈'][i % 7],
    left: Math.random() * 100,
    delay: Math.random() * 0.6,
    duration: 1.8 + Math.random() * 1.4,
    size: 1.2 + Math.random() * 1.4,
}));
</script>

<template>
    <div class="pointer-events-none fixed inset-0 z-50 overflow-hidden">
        <span
            v-for="p in pieces"
            :key="p.id"
            class="confetti-piece absolute -top-12"
            :style="{
                left: p.left + '%',
                fontSize: p.size + 'rem',
                animationDelay: p.delay + 's',
                animationDuration: p.duration + 's',
            }"
        >
            {{ p.emoji }}
        </span>
    </div>
</template>

<style scoped>
.confetti-piece {
    animation-name: fall;
    animation-timing-function: ease-in;
    animation-fill-mode: forwards;
}

@keyframes fall {
    to {
        transform: translateY(110vh) rotate(540deg);
    }
}
</style>
